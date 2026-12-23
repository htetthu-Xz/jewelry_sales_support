<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use App\Models\User;
use App\Services\ShopReceiptProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SaleCheckoutTest extends TestCase
{
    public function test_posting_exact_cash_and_extra_cash_preserves_immutable_sale_snapshots(): void
    {
        $this->localTransaction(function (): void {
            [$data, $item, $grade] = $this->sample();
            $second = $this->piece($item->created_by, $grade);
            $data['items'][] = array_replace($data['items'][0], ['code' => $second->item_code]);
            $data['expected_total'] = '4';
            $data['discount'] = '2';
            $data['payment']['received'] = '6';
            $reply = $this->postJson('/sales/checkout', $data)->assertOk();
            $path = $reply->json('receipt');
            $this->assertStringStartsWith('/sales/receipts/', $path);
            $this->assertSame('sold', $item->fresh()->status);
            $this->assertSame('sold', $second->fresh()->status);
            $this->getJson('/sales/inventory/'.$item->item_code)->assertNotFound();
            $this->get('/inventory/'.$item->item_code.'/edit')->assertConflict();
            $this->patch('/inventory/'.$item->item_code.'/availability', ['status' => 'available'])->assertConflict();
            $this->delete('/inventory/'.$item->item_code)->assertConflict();
            $this->get('/inventory?status=sold')->assertOk();

            $this->postJson('/sales/checkout', $data)->assertOk()->assertJsonPath('receipt', $path);
            $data['payment']['received'] = '7';
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'request');
            $data['request_id'] = (string) Str::uuid();
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'stock');
            $this->assertSame(1, DB::table('sales')->where('cashier_id', $item->created_by)->count());
            DB::table('shop_daily_gold_rates')->where('rate_date', '2030-04-12')->where('purity_grade_id', $grade)->update(['amount_mmk' => 99999]);

            $this->patch('/shop-settings', ['name' => 'Renamed Test Shop'])->assertRedirect('/shop-settings');
            $this->get($path)->assertOk()->assertViewHas('payload', function (array $payload): bool {
                return $payload['total'] === '4' && $payload['items'][0]['rate'] === '6400'
                    && $payload['items'][0]['gold'] === '1' && $payload['items'][0]['wastage'] === '1'
                    && $payload['payment'] === ['method' => 'cash', 'change' => '2', 'received' => '6']
                    && $payload['shop'] == ['name' => 'Original Test Shop', 'address' => 'Test Street', 'phone' => '09 000 000 000']
                    && count($payload['items']) === 2;
            });
        });
    }

    public function test_underpayment_changed_rates_and_changed_stock_do_not_post_any_part_of_sale(): void
    {
        $this->localTransaction(function (): void {
            [$data, $item, $grade] = $this->sample();
            $data['payment']['received'] = '2';
            $this->postJson('/sales/checkout', $data)->assertUnprocessable()->assertJsonValidationErrors('payment.received');
            $data['payment']['received'] = '3';
            DB::table('shop_daily_gold_rates')->where('rate_date', '2030-04-12')->where('purity_grade_id', $grade)->update(['amount_mmk' => 6500]);
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'rate');

            $data['items'][0]['rate'] = '6500';
            $data['items'][0]['gross'] = 9;
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'stock');
            $this->assertSame('available', $item->fresh()->status);
            $this->assertDatabaseMissing('sales', ['request_id' => $data['request_id']]);
            $this->assertDatabaseMissing('sale_pieces', ['inventory_item_id' => $item->id]);

            $data['items'][0]['gross'] = 1;
            $reply = $this->postJson('/sales/checkout', $data)->assertOk();
            $this->get($reply->json('receipt'))->assertOk()->assertViewHas('payload', fn (array $payload): bool => $payload['payment']['change'] === '0');
        });
    }

    public function test_zero_value_counter_sale_is_rejected_without_selling_stock(): void
    {
        $this->localTransaction(function (): void {
            [$data, $item] = $this->sample();
            $zero = array_replace_recursive($data, [
                'discount' => '3', 'expected_total' => '0', 'payment' => ['received' => '0'],
            ]);
            $this->postJson('/sales/checkout', $zero)->assertUnprocessable()
                ->assertJsonValidationErrors('discount')
                ->assertJsonPath('errors.discount.0', 'Discount must leave a positive amount due.');
            $this->assertSame('available', $item->fresh()->status);
            $this->assertDatabaseMissing('sales', ['request_id' => $data['request_id']]);
            $this->assertDatabaseMissing('sale_pieces', ['inventory_item_id' => $item->id]);

            $positive = array_replace_recursive($data, [
                'discount' => '2', 'expected_total' => '1', 'payment' => ['received' => '1'],
            ]);
            $reply = $this->postJson('/sales/checkout', $positive)->assertOk();
            $this->assertSame('sold', $item->fresh()->status);
            $this->get($reply->json('receipt'))->assertOk()->assertViewHas('payload', fn (array $payload): bool => $payload['total'] === '1');
            $this->postJson('/sales/checkout', $positive)->assertOk()->assertJsonPath('receipt', $reply->json('receipt'));
        });
    }

    public function test_authorization_missing_rate_and_request_validation_block_checkout(): void
    {
        $this->postJson('/sales/checkout', [])->assertUnauthorized();
        $this->localTransaction(function (): void {
            $this->actingAs(User::factory()->create());
            $this->postJson('/sales/checkout', [])->assertForbidden();
            [$data, $item, $grade] = $this->sample();

            $this->postJson('/sales/checkout', array_replace_recursive($data, ['payment' => ['method' => 'transfer']]))
                ->assertUnprocessable()->assertJsonValidationErrors('payment.method');
            $bad = $data;
            unset($bad['items'][0]['wastage']);
            $this->postJson('/sales/checkout', $bad)->assertUnprocessable()->assertJsonValidationErrors('items.0.wastage');
            $this->postJson('/sales/checkout', array_replace($data, ['discount' => '4']))
                ->assertUnprocessable()->assertJsonValidationErrors('discount');
            $this->postJson('/sales/checkout', array_replace($data, ['items' => [$data['items'][0], $data['items'][0]]]))
                ->assertUnprocessable()->assertJsonValidationErrors('items.0.code');
            DB::table('shop_daily_gold_rates')->where('rate_date', '2030-04-12')->where('purity_grade_id', $grade)->delete();
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'rate');
            $this->assertSame('available', $item->fresh()->status);
        });
    }

    public function test_shop_settings_keep_saved_branding_separate_from_unsaved_form_values(): void
    {
        $this->localTransaction(function (): void {
            $this->actingAs(User::factory()->create(['is_admin' => true]));
            DB::table('shop_receipt_profiles')->where('id', 1)->delete();

            $this->get('/shop-settings')->assertOk()
                ->assertViewHas('payload', fn (array $payload): bool => $payload['profile'] === null && $payload['form'] === null)
                ->assertSee('data-shop-name=""', false);
            $this->get('/inventory')->assertOk()->assertSee('data-shop-name=""', false);

            $this->patch('/shop-settings', ['name' => 'Golden & Co.', 'address' => 'Yangon'])
                ->assertRedirect('/shop-settings');
            $this->get('/shop-settings')->assertOk()
                ->assertViewHas('payload', fn (array $payload): bool => $payload['saved'] === true);
            $this->get('/shop-settings')->assertOk()
                ->assertViewHas('payload', fn (array $payload): bool => $payload['saved'] === false);
            $this->patch('/shop-settings', ['name' => 'Golden & Co.', 'address' => 'New address'])
                ->assertRedirect('/shop-settings');
            $this->get('/shop-settings')->assertOk()
                ->assertViewHas('payload', fn (array $payload): bool => $payload['saved'] === true && $payload['profile']['address'] === 'New address');
            $this->get('/inventory')->assertOk()->assertSee('data-shop-name="Golden &amp; Co."', false);

            $this->from('/shop-settings')->patch('/shop-settings', ['name' => 'Unsaved name', 'phone' => str_repeat('1', 61)])
                ->assertRedirect('/shop-settings')->assertSessionHasErrors('phone');
            $this->get('/shop-settings')->assertOk()
                ->assertViewHas('payload', fn (array $payload): bool => $payload['profile']['name'] === 'Golden & Co.'
                    && $payload['form']['name'] === 'Unsaved name')
                ->assertSee('data-shop-name="Golden &amp; Co."', false);
        });
    }


    public function test_shop_settings_are_admin_only_and_required_before_confirming(): void
    {
        $this->get('/shop-settings')->assertRedirect('/admin/login');
        $this->patchJson('/shop-settings', ['name' => 'Blocked'])->assertUnauthorized();

        $this->localTransaction(function (): void {
            $this->actingAs(User::factory()->create());
            $this->get('/shop-settings')->assertForbidden();
            $this->patchJson('/shop-settings', ['name' => 'Blocked'])->assertForbidden();

            [$data, $item] = $this->sample();
            DB::table('shop_receipt_profiles')->where('id', 1)->delete();

            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'shop-profile');
            $this->assertSame('available', $item->fresh()->status);
            $this->assertDatabaseMissing('sales', ['request_id' => $data['request_id']]);

            $this->patchJson('/shop-settings', ['name' => ' '])->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->patchJson('/shop-settings', ['name' => 'Valid Shop', 'phone' => str_repeat('1', 61)])
                ->assertUnprocessable()->assertJsonValidationErrors('phone');
            $this->from('/shop-settings')->patch('/shop-settings', ['name' => 'Valid Shop', 'address' => 'Test address'])
                ->assertRedirect('/shop-settings');
            $this->get('/shop-settings')->assertOk()->assertViewHas('payload', fn (array $payload): bool => $payload['profile'] === ['name' => 'Valid Shop', 'address' => 'Test address', 'phone' => null]);
            $path = $this->postJson('/sales/checkout', $data)->assertOk()->json('receipt');
            $this->get($path)->assertOk()->assertViewHas('payload', fn (array $payload): bool => $payload['shop'] == ['name' => 'Valid Shop', 'address' => 'Test address', 'phone' => null]);

            // A sale from before shop settings existed must not inherit today's profile.
            DB::table('sales')->where('request_id', $data['request_id'])->update(['shop_snapshot' => null]);
            $this->get($path)->assertOk()->assertViewHas('payload', fn (array $payload): bool => $payload['shop'] === null);
        });
    }

    public function test_history_pages_completed_sales_and_searches_saved_details_without_exposing_full_phone(): void
    {
        $this->get('/sales/history')->assertRedirect('/admin/login');
        $this->get('/sales/history/receipts/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertRedirect('/admin/login');
        $this->postJson('/sales/history/search', [])->assertUnauthorized();
        $this->localTransaction(function (): void {
            $this->actingAs(User::factory()->create());
            $this->get('/sales/history')->assertForbidden();
            $this->get('/sales/history/receipts/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertForbidden();
            $this->postJson('/sales/history/search', [])->assertForbidden();

            [$data, $first, $grade] = $this->sample();
            $first->update(['name' => 'Historical pendant 100%']);
            $data['customer'] = ['name' => 'Synthetic History Customer', 'phone' => '၀၉ ၁၂၃ ၄၅၆ ၇၈၉'];
            $receipt = $this->postJson('/sales/checkout', $data)->assertOk()->json('receipt');
            $this->assertDatabaseHas('sales', [
                'request_id' => $data['request_id'], 'customer_name' => 'Synthetic History Customer', 'customer_phone' => '09123456789',
            ]);
            $original = $this->get($receipt)->assertOk()->assertViewHas('screen', 'sale-receipt')
                ->assertDontSee('09123456789')->assertDontSee('Synthetic History Customer');
            $historyReceipt = '/sales/history/receipts/'.basename($receipt);
            $this->get($historyReceipt)->assertOk()->assertViewHas('screen', 'sale-history-receipt')
                ->assertViewHas('payload', $original->viewData('payload'))
                ->assertDontSee('09123456789')->assertDontSee('Synthetic History Customer');
            $retry = $data;
            $retry['customer']['phone'] = '09123456789';
            $this->postJson('/sales/checkout', $retry)->assertOk()->assertJsonPath('receipt', $receipt);

            unset($data['customer']);
            for ($i = 0; $i < 10; $i++) {
                $item = $this->piece($first->created_by, $grade);
                $data['items'][0]['code'] = $item->item_code;
                $data['request_id'] = (string) Str::uuid();
                $this->postJson('/sales/checkout', $data)->assertOk();
            }

            $this->get('/sales/history')->assertOk()->assertViewHas('payload', fn (array $payload): bool =>
                $payload['total'] === 11 && count($payload['rows']) === 10 && $payload['lastPage'] === 2
            );
            $filters = ['period' => 'today', 'page' => 2];
            $this->postJson('/sales/history/search', $filters)->assertOk()->assertJsonCount(1, 'rows')
                ->assertJsonPath('rows.0.receipt', $historyReceipt)->assertJsonPath('rows.0.phone', '••• 789')
                ->assertDontSee('09123456789');

            foreach (['Historical pendant', '100%', 'Synthetic History', '09 123 456 789', basename($receipt)] as $term) {
                $this->postJson('/sales/history/search', ['period' => 'today', 'page' => 1, 'query' => $term])
                    ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('rows.0.receipt', $historyReceipt);
            }
            $this->postJson('/sales/history/search', ['period' => 'today', 'page' => 1, 'query' => 'absent'])
                ->assertOk()->assertJsonPath('total', 0);

            DB::table('sales')->where('receipt_code', basename($receipt))->update(['sold_at' => '2030-04-11 17:29:59']);
            $this->postJson('/sales/history/search', ['period' => 'yesterday', 'page' => 1])->assertOk()
                ->assertJsonPath('rows.0.receipt', $historyReceipt)->assertJsonPath('total', 1);
            $this->postJson('/sales/history/search', ['period' => 'today', 'page' => 1])->assertOk()->assertJsonPath('total', 10);
            $this->postJson('/sales/history/search', ['period' => 'date', 'date' => '2030-04-11', 'page' => 1])
                ->assertOk()->assertJsonPath('total', 1);
        });
    }

    public function test_customer_fields_are_independently_optional_and_invalid_phone_does_not_post(): void
    {
        $this->localTransaction(function (): void {
            [$data, $item, $grade] = $this->sample();
            $data['customer'] = ['phone' => 'abc'];
            $this->postJson('/sales/checkout', $data)->assertUnprocessable()->assertJsonValidationErrors('customer.phone');
            $this->assertSame('available', $item->fresh()->status);

            $data['customer'] = ['name' => 'Customer without phone'];
            $this->postJson('/sales/checkout', $data)->assertOk();
            $this->assertDatabaseHas('sales', [
                'request_id' => $data['request_id'], 'customer_name' => 'Customer without phone', 'customer_phone' => null,
            ]);

            $another = $this->piece($item->created_by, $grade);
            $data['request_id'] = (string) Str::uuid();
            $data['items'][0]['code'] = $another->item_code;
            $data['customer'] = ['phone' => '097654321'];
            $this->postJson('/sales/checkout', $data)->assertOk();
            $this->assertDatabaseHas('sales', [
                'request_id' => $data['request_id'], 'customer_name' => null, 'customer_phone' => '097654321',
            ]);
        });
    }

    public function test_dashboard_uses_completed_sales_and_yangon_day_boundaries(): void
    {
        $this->localTransaction(function (): void {
            [$data, $piece, $grade] = $this->sample();
            $this->get('/dashboard')->assertOk()->assertViewHas('payload', fn (array $payload): bool =>
                $payload['sales']['amount'] === '0' && $payload['sales']['receipts'] === 0
                && $payload['sales']['pieces'] === 0 && count($payload['sales']['trend']) === 7
            );

            $post = function (string $utc, int $pieceCount = 1) use ($data, $piece, $grade): string {
                $request = $data;
                $request['request_id'] = (string) Str::uuid();
                $request['items'] = [];
                for ($i = 0; $i < $pieceCount; $i++) {
                    $next = $this->piece($piece->created_by, $grade);
                    $request['items'][] = array_replace($data['items'][0], ['code' => $next->item_code]);
                }
                $request['discount'] = '1';
                $request['expected_total'] = (string) ($pieceCount * 3 - 1);
                $request['payment']['received'] = '10';
                $code = basename($this->postJson('/sales/checkout', $request)->assertOk()->json('receipt'));
                DB::table('sales')->where('receipt_code', $code)->update(['sold_at' => $utc]);

                return $code;
            };

            $old = $post('2030-04-05 17:29:59');
            $firstDay = $post('2030-04-05 17:30:00');
            $yesterday = $post('2030-04-11 17:29:59');
            $today = $post('2030-04-11 17:30:00', 2);
            $latest = $post('2030-04-11 17:30:00');

            $this->assertSame('available', $piece->fresh()->status);
            $this->get('/dashboard')->assertOk()->assertViewHas('payload', function (array $payload) use ($latest, $today, $yesterday, $firstDay, $old): bool {
                $sales = $payload['sales'];
                $this->assertSame('7', $sales['amount']);
                $this->assertSame(2, $sales['receipts']);
                $this->assertSame(3, $sales['pieces']);
                $this->assertSame(['2030-04-06', '2030-04-07', '2030-04-08', '2030-04-09', '2030-04-10', '2030-04-11', '2030-04-12'], array_column($sales['trend'], 'date'));
                $this->assertSame(['2', '0', '0', '0', '0', '2', '7'], array_column($sales['trend'], 'amount'));
                $this->assertSame([$latest, $today, $yesterday, $firstDay, $old], array_column($sales['recent'], 'reference'));
                $this->assertSame(['2', '5', '2', '2', '2'], array_column($sales['recent'], 'amount'));

                return true;
            });

            DB::table('sales')->where('receipt_code', $latest)->update(['total_mmk' => '9007199254740993']);
            $this->get('/dashboard')->assertOk()->assertViewHas('payload', fn (array $payload): bool =>
                $payload['sales']['amount'] === '9007199254740998'
            );
        });
    }

    public function test_stone_set_checkout_rechecks_composition_and_keeps_mixed_receipts_immutable(): void
    {
        $this->localTransaction(function (): void {
            [$data, $item, $grade] = $this->sample();
            $plain = $this->piece($item->created_by, $grade);
            $gems = [
                ['type' => 'jade', 'quantity' => 1, 'value' => 600000],
                ['type' => 'diamond', 'quantity' => 2, 'value' => 50000],
            ];
            $item->forceFill(['piece_type' => 'stone_set', 'gross_weight_hundredths' => 4400,
                'net_gold_weight_hundredths' => 4000, 'gemstones' => $gems])->save();
            $plain->forceFill(['gross_weight_hundredths' => 800])->save();
            DB::table('shop_daily_gold_rates')->where('rate_date', '2030-04-12')->where('purity_grade_id', $grade)
                ->update(['amount_mmk' => 10400000]);
            $data['items'][0] = array_replace($data['items'][0], ['gross' => 4400, 'wastage' => 200,
                'workmanship' => '100000', 'rate' => '10400000', 'composition' => ['net' => '4000', 'gemstones' => $gems]]);
            $data['items'][] = ['code' => $plain->item_code, 'grade' => $grade, 'gross' => 800, 'wastage' => 0,
                'workmanship' => '50000', 'rate' => '10400000', 'source' => 'shop'];
            $data['expected_total'] = '4800000';
            $data['discount'] = '62500';
            $data['payment']['received'] = '4800000';

            $missing = $data;
            unset($missing['items'][0]['composition']);
            $this->postJson('/sales/checkout', $missing)->assertConflict()->assertJsonPath('reason', 'stock');
            $unknown = $gems;
            $unknown[1]['value'] = null;
            $item->forceFill(['gemstones' => $unknown])->save();
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'stock');
            $changed = $gems;
            $changed[0]['value'] += 1000;
            $changed[1]['value'] -= 1000;
            $item->forceFill(['gemstones' => $changed])->save();
            $this->postJson('/sales/checkout', $data)->assertConflict()->assertJsonPath('reason', 'stock');
            $this->assertDatabaseMissing('sales', ['request_id' => $data['request_id']]);
            $this->assertSame('available', $item->fresh()->status);
            $this->assertSame('available', $plain->fresh()->status);

            $item->forceFill(['gemstones' => $gems])->save();
            $path = $this->postJson('/sales/checkout', $data)->assertOk()->json('receipt');
            $this->assertSame('sold', $item->fresh()->status);
            $this->assertSame('sold', $plain->fresh()->status);
            $this->postJson('/sales/checkout', $data)->assertOk()->assertJsonPath('receipt', $path);
            $before = $this->get($path)->assertOk()->viewData('payload');
            $this->assertSame('4800000', $before['total']);
            $this->assertSame('3250000', $before['items'][0]['gold']);
            $this->assertSame('650000', $before['items'][0]['gemstoneValue']);
            $this->assertSame('4000', $before['items'][0]['net']);
            $this->assertEquals($gems, $before['items'][0]['gemstones']);
            $this->assertSame('700000', $before['items'][1]['total']);
            $this->assertArrayNotHasKey('net', $before['items'][1]);

            $item->forceFill(['net_gold_weight_hundredths' => 3900, 'gemstones' => $changed])->save();
            DB::table('shop_daily_gold_rates')->where('rate_date', '2030-04-12')->where('purity_grade_id', $grade)
                ->update(['amount_mmk' => 9800000]);
            $this->assertSame($before, $this->get('/sales/history/receipts/'.basename($path))->assertOk()->viewData('payload'));
        });
    }


    private function sample(): array
    {
        $this->travelTo(CarbonImmutable::parse('2030-04-12T03:00:00Z'));
        $cashier = User::factory()->create(['is_admin' => true]);
        $this->actingAs($cashier);
        app(ShopReceiptProfile::class)->save(['name' => 'Original Test Shop', 'address' => 'Test Street', 'phone' => '09 000 000 000']);
        $grade = PurityGrade::query()->where('is_active', true)->firstOrFail()->id;
        DB::table('shop_daily_gold_rates')->upsert([
            ['purity_grade_id' => $grade, 'rate_date' => '2030-04-12', 'amount_mmk' => 6400, 'created_at' => now(), 'updated_at' => now()],
        ], ['rate_date', 'purity_grade_id'], ['amount_mmk']);
        $item = $this->piece($cashier->id, $grade);
        $data = [
            'request_id' => (string) Str::uuid(), 'rate_date' => '2030-04-12', 'expected_total' => '3', 'discount' => '0',
            'payment' => ['method' => 'cash', 'received' => '3'],
            'items' => [['code' => $item->item_code, 'grade' => $grade, 'gross' => 1, 'wastage' => 1, 'workmanship' => '1',
                'rate' => '6400', 'source' => 'shop']],
        ];

        return [$data, $item, $grade];
    }

    private function piece(int $owner, int $grade): InventoryItem
    {
        $piece = new InventoryItem;
        $piece->forceFill([
            'name' => 'Synthetic checkout sample', 'item_code' => 'JSS-'.strtoupper(bin2hex(random_bytes(6))),
            'category' => 'ring', 'purity_grade_id' => $grade, 'intake_date' => '2030-04-12', 'source' => 'in_house',
            'gross_weight_hundredths' => 1, 'status' => 'available', 'created_by' => $owner,
        ])->save();

        return $piece;
    }

    private function localTransaction(callable $test): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('jewelry_sales', $db->getDatabaseName());
        $this->assertContains($db->getConfig('host'), ['127.0.0.1', 'localhost', '::1']);
        $engines = $db->select("select ENGINE from information_schema.TABLES where TABLE_SCHEMA=database() and TABLE_NAME in ('users','inventory_items','shop_daily_gold_rates','sales','sale_pieces','sale_payments','shop_receipt_profiles')");
        $this->assertCount(7, $engines);
        foreach ($engines as $table) {
            $this->assertSame('innodb', strtolower($table->ENGINE));
        }
        $db->beginTransaction();
        try {
            $test();
        } finally {
            $db->rollBack();
            $this->travelBack();
        }
    }
}
