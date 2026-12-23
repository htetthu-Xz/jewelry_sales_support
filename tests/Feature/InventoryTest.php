<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    public function test_inventory_lists_sold_pieces_last_across_pages_and_can_filter_them(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->firstOrFail();
            $prefix = 'Sold ordering '.Str::uuid();
            $codes = [];
            foreach (['sold', ...array_fill(0, 20, 'available'), 'unavailable', 'sold'] as $status) {
                $code = 'JSS-'.strtoupper(bin2hex(random_bytes(6)));
                $codes[] = $code;
                DB::table('inventory_items')->insert([
                    'item_code' => $code, 'name' => $prefix, 'category' => 'ring',
                    'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-20',
                    'source' => 'in_house', 'gross_weight_hundredths' => 100, 'status' => $status,
                    'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $query = '/inventory?'.http_build_query(['q' => $prefix, 'category' => 'ring', 'grade' => $grade->id]);
            $first = $this->get($query)->assertOk()->viewData('payload')['items'];
            $this->assertSame(23, $first['total']);
            $this->assertSame(10, $first['per_page']);
            $this->assertSame(3, $first['last_page']);
            $this->assertSame(array_reverse(array_slice($codes, 12, 10)), array_column($first['data'], 'code'));
            $middle = $this->get($first['next_page_url'])->assertOk()->viewData('payload')['items'];
            $this->assertSame(2, $middle['current_page']);
            $this->assertSame(array_reverse(array_slice($codes, 2, 10)), array_column($middle['data'], 'code'));
            $last = $this->get($middle['next_page_url'])->assertOk()->viewData('payload')['items'];
            $this->assertSame(3, $last['current_page']);
            $this->assertNull($last['next_page_url']);
            $this->assertSame([$codes[1], $codes[22], $codes[0]], array_column($last['data'], 'code'));
            $available = $this->get($query.'&status=available')->assertOk()->viewData('payload')['items'];
            $this->assertSame(20, $available['total']);
            $this->assertCount(10, $available['data']);
            $availableLast = $this->get($available['next_page_url'])->assertOk()->viewData('payload')['items'];
            $this->assertCount(10, $availableLast['data']);
            $this->assertSame(array_fill(0, 10, 'available'), array_column($availableLast['data'], 'status'));
            $this->assertNull($availableLast['next_page_url']);
            $sold = $this->get($query.'&status=sold')->assertOk()->viewData('payload')['items'];
            $this->assertSame([$codes[22], $codes[0]], array_column($sold['data'], 'code'));
            $this->assertSame(['sold', 'sold'], array_column($sold['data'], 'status'));
        });
    }


    public function test_sale_draft_uses_only_available_inventory_and_current_defaults(): void
    {
        $this->withFixture(function (User $user): void {
            $this->get('/sales/new')->assertRedirect('/admin/login');
            $this->getJson('/sales/inventory')->assertUnauthorized();
            $this->getJson('/sales/inventory/JSS-000000000000')->assertUnauthorized();
            $this->actingAs($user);
            $this->getJson('/sales/inventory')->assertForbidden();
            $this->getJson('/sales/inventory/JSS-000000000000')->assertForbidden();
            $user->forceFill(['is_admin' => true])->save();

            $grade = PurityGrade::query()->firstOrFail();
            $prefix = 'Synthetic sales '.Str::uuid();
            $codes = array_map(fn () => 'JSS-'.strtoupper(bin2hex(random_bytes(6))), range(1, 5));
            foreach ([
                [$codes[0], 'ring', 'available', null, null, null],
                [$codes[1], 'ring', 'available', 0, 0, null],
                [$codes[2], 'ring', 'unavailable', null, null, null],
                [$codes[3], 'ring', 'available', null, null, now()],
                [$codes[4], 'pendant', 'available', 928, 25000, null],
            ] as [$code, $category, $status, $wastage, $workmanship, $deleted]) {
                DB::table('inventory_items')->insert([
                    'item_code' => $code, 'name' => $prefix,
                    'category' => $category, 'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-16',
                    'source' => 'in_house', 'gross_weight_hundredths' => 100, 'status' => $status,
                    'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => $deleted,
                    'default_wastage_hundredths' => $wastage, 'default_workmanship_mmk' => $workmanship,
                ]);
            }

            $this->get('/sales/new')->assertOk()->assertViewHas('screen', 'sale-draft');
            $this->getJson('/sales/inventory?'.http_build_query(['q' => $prefix, 'category' => 'ring', 'grade' => $grade->id]))
                ->assertOk()->assertJsonCount(2, 'items')
                ->assertJsonPath('items.0.code', $codes[1])->assertJsonPath('items.0.wastage.yway', '0.00')
                ->assertJsonPath('items.0.workmanship', 0)
                ->assertJsonPath('items.1.code', $codes[0])->assertJsonPath('items.1.wastage', null)
                ->assertJsonPath('items.1.workmanship', null)->assertJsonPath('hasMore', false);
            $this->getJson('/sales/inventory?'.http_build_query(['q' => $codes[4]]))
                ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.code', $codes[4]);
            $this->getJson('/sales/inventory?'.http_build_query(['q' => $prefix, 'grade' => $grade->id + 99999]))
                ->assertOk()->assertJsonCount(0, 'items');
            $this->getJson('/sales/inventory?'.http_build_query(['q' => $prefix.'%']))
                ->assertOk()->assertJsonCount(0, 'items');
            $this->getJson('/sales/inventory?category=invalid')->assertUnprocessable();
            $this->getJson('/sales/inventory/'.$codes[4])->assertOk()
                ->assertJsonPath('wastage.pae', 1)->assertJsonPath('wastage.yway', '1.28')
                ->assertJsonPath('workmanship', 25000);
            $this->getJson('/sales/inventory/'.$codes[2])->assertNotFound();
            $this->getJson('/sales/inventory/'.$codes[3])->assertNotFound();

            InventoryItem::query()->where('item_code', $codes[0])->update(['status' => 'unavailable']);
            $this->getJson('/sales/inventory/'.$codes[0])->assertNotFound();
        });
    }

    public function test_optional_sale_defaults_round_trip_without_erasing_omitted_updates(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->firstOrFail();
            $data = ['name' => 'Synthetic defaults '.Str::random(9), 'category' => 'ring',
                'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-16', 'source' => 'in_house',
                'kyattha' => '0', 'pae' => '1', 'yway' => '0'];

            $this->post('/inventory', $data)->assertRedirect();
            $unset = InventoryItem::query()->where('name', $data['name'])->firstOrFail();
            $this->assertNull($unset->default_wastage_hundredths);
            $this->assertNull($unset->default_workmanship_mmk);

            $data['name'] .= ' set';
            $this->post('/inventory', $data + [
                'default_wastage_pae' => '0', 'default_wastage_yway' => '0', 'default_workmanship_mmk' => '0',
            ])->assertRedirect();
            $item = InventoryItem::query()->where('name', $data['name'])->firstOrFail();
            $this->assertSame(0, (int) $item->default_wastage_hundredths);
            $this->assertSame(0, (int) $item->default_workmanship_mmk);

            $code = $item->item_code;
            $this->put("/inventory/$code", $data + ['status' => 'available',
                'default_wastage_pae' => '2', 'default_wastage_yway' => '1.28',
                'default_workmanship_mmk' => '50000'])->assertRedirect();
            $this->assertSame(1728, (int) $item->fresh()->default_wastage_hundredths);
            $this->assertSame(50000, (int) $item->fresh()->default_workmanship_mmk);
            $this->get("/inventory/$code/edit")->assertOk()->assertViewHas('payload', fn ($payload) => $payload['item']['saleDefaults']['wastage']['pae'] === 2
                && $payload['item']['saleDefaults']['wastage']['yway'] === '1.28'
                && (int) $payload['item']['saleDefaults']['workmanship'] === 50000);

            $this->put("/inventory/$code", array_replace($data, ['name' => $data['name'].' renamed', 'status' => 'available']))->assertRedirect();
            $this->assertSame(1728, (int) $item->fresh()->default_wastage_hundredths);
            $this->assertSame(50000, (int) $item->fresh()->default_workmanship_mmk);

            $this->from("/inventory/$code/edit")->put("/inventory/$code", $data + ['status' => 'available',
                'default_wastage_pae' => '16', 'default_wastage_yway' => '0',
                'default_workmanship_mmk' => '1000000000'])
                ->assertSessionHasErrors(['default_wastage_pae', 'default_workmanship_mmk'])
                ->assertSessionHas('_old_input.default_wastage_pae', '16');
            $this->assertSame(1728, (int) $item->fresh()->default_wastage_hundredths);

            $this->from("/inventory/$code/edit")->put("/inventory/$code", $data + ['status' => 'available',
                'default_wastage_yway' => '8'])->assertSessionHasErrors('default_wastage_yway');
            $this->assertSame(1728, (int) $item->fresh()->default_wastage_hundredths);

            $this->put("/inventory/$code", $data + ['status' => 'available',
                'default_wastage_pae' => '', 'default_wastage_yway' => '',
                'default_workmanship_mmk' => ''])->assertRedirect();
            $this->assertNull($item->fresh()->default_wastage_hundredths);
            $this->assertNull($item->fresh()->default_workmanship_mmk);
            $this->put("/inventory/$code", $data + ['status' => 'available', 'default_wastage_yway' => '0.25'])->assertRedirect();
            $this->assertSame(25, (int) $item->fresh()->default_wastage_hundredths);
        });
    }

    public function test_dashboard_counts_active_stock_and_yangon_registration_day(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00', 'Asia/Yangon'));

            try {
                $start = CarbonImmutable::parse('2026-12-16 00:00:00', 'Asia/Yangon')->utc();
                $end = $start->addDay();
                $baseAvailable = InventoryItem::query()->where('status', 'available')->withoutCustomerHold()->count();
                $baseUnavailable = InventoryItem::query()->where('status', 'unavailable')->count();
                $baseToday = InventoryItem::query()->where('created_at', '>=', $start)
                    ->where('created_at', '<', $end)->count();
                $grade = PurityGrade::query()->firstOrFail();
                $rows = [
                    ['available', '2026-12-15 17:29:59', null],
                    ['available', '2026-12-15 17:30:00', null],
                    ['unavailable', '2026-12-16 17:29:59', null],
                    ['available', '2026-12-16 17:30:00', null],
                    ['available', '2026-12-16 06:00:00', '2026-12-16 07:00:00'],
                ];
                foreach ($rows as [$status, $created, $deleted]) {
                    DB::table('inventory_items')->insert([
                        'item_code' => 'JSS-'.strtoupper(Str::random(12)), 'name' => 'Synthetic dashboard',
                        'category' => 'ring', 'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-16',
                        'source' => 'in_house', 'gross_weight_hundredths' => 100, 'status' => $status,
                        'created_by' => $user->id, 'created_at' => $created, 'updated_at' => $created,
                        'deleted_at' => $deleted,
                    ]);
                }

                $this->get('/dashboard')->assertOk()->assertViewHas('payload', fn ($payload) => $payload['available'] === $baseAvailable + 3
                    && $payload['unavailable'] === $baseUnavailable + 1
                    && $payload['newToday'] === $baseToday + 2);
            } finally {
                $this->travelBack();
            }
        });
    }

    public function test_edit_availability_and_label_payload_preserve_identity(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->where('code', '16P')->firstOrFail();
            $name = 'Synthetic '.Str::random(10);
            $data = ['name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased', 'kyattha' => '0', 'pae' => '3', 'yway' => '2.50'];
            $this->post('/inventory', $data)->assertRedirect()->assertSessionHas('inventory_notice', 'inventory.notice.created');
            $item = InventoryItem::query()->where('name', $name)->firstOrFail();
            $code = $item->item_code;
            $this->get("/inventory/$code/edit")->assertOk()->assertViewHas('screen', 'inventory-edit');
            $this->from("/inventory/$code/edit")->put("/inventory/$code", array_replace($data, ['yway' => '8', 'status' => 'unavailable']))
                ->assertRedirect("/inventory/$code/edit")->assertSessionHasErrors('yway')->assertSessionHas('_old_input.name', $name)
                ->assertSessionMissing('inventory_notice');
            $this->assertSame('available', $item->fresh()->status);
            $this->put("/inventory/$code", array_replace($data, ['name' => $name.' revised', 'status' => 'unavailable']))
                ->assertRedirect("/inventory/$code")->assertSessionHas('inventory_notice', 'inventory.notice.updated');
            $this->assertSame($code, $item->fresh()->item_code);
            $this->assertSame('unavailable', $item->fresh()->status);
            $this->get('/inventory?status=unavailable&q='.$code)->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 1);
            $this->patch("/inventory/$code/availability", ['status' => 'available'])
                ->assertRedirect("/inventory/$code")->assertSessionHas('inventory_notice', 'inventory.notice.availability');
            $this->assertSame('available', $item->fresh()->status);
            $this->get("/inventory/$code")->assertOk()->assertViewHas('payload', function ($payload) use ($code, $name) {
                $svg = base64_decode(substr($payload['qrImage'], strlen('data:image/svg+xml;base64,')), true);

                return $payload['item']['code'] === $code && str_contains($svg, '<svg') && str_contains($payload['item']['name'], $name);
            });
            $this->get("/inventory/$code/label")->assertOk()->assertSee('0 / 3 / 2.50');
        });
    }

    public function test_inventory_routes_require_admin(): void
    {
        foreach (['/inventory', '/inventory/register', '/inventory/JSS-UNKNOWN', '/inventory/JSS-UNKNOWN/label'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->post('/inventory', [])->assertRedirect('/admin/login');
        $this->delete('/inventory/JSS-UNKNOWN')->assertRedirect('/admin/login');

        $this->withFixture(function (User $user): void {
            $this->actingAs($user)->get('/inventory')->assertForbidden();
            $this->actingAs($user)->get('/inventory/register')->assertForbidden();
            $this->actingAs($user)->get('/inventory/JSS-UNKNOWN/label')->assertForbidden();
            $this->actingAs($user)->post('/inventory', [])->assertForbidden();
            $this->actingAs($user)->delete('/inventory/JSS-UNKNOWN')->assertForbidden();
        });
    }

    public function test_soft_delete_retains_row_and_code_but_removes_all_active_access(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $name = 'Synthetic '.Str::random(12);
            $grade = PurityGrade::query()->firstOrFail();
            $activeBefore = InventoryItem::query()->count();
            $data = ['name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased', 'kyattha' => '1', 'pae' => '0', 'yway' => '0'];
            $this->post('/inventory', $data)->assertRedirect()->assertSessionHas('inventory_notice', 'inventory.notice.created');
            $item = InventoryItem::query()->where('name', $name)->firstOrFail();
            $this->assertSame($activeBefore + 1, InventoryItem::query()->count());
            $code = $item->item_code;
            $this->get("/inventory/$code")->assertOk()->assertSee('data-inventory-notice="inventory.notice.created"', false);
            $this->get("/inventory/$code")->assertOk()->assertDontSee('data-inventory-notice="inventory.notice.created"', false);

            $this->delete("/inventory/$code")->assertRedirect('/inventory')
                ->assertSessionHas('inventory_notice', 'inventory.notice.deleted');
            $this->assertFalse(InventoryItem::query()->where('item_code', $code)->exists());
            $this->assertSame($activeBefore, InventoryItem::query()->count());
            $this->assertNotNull(InventoryItem::withTrashed()->where('item_code', $code)->firstOrFail()->deleted_at);
            $this->get('/inventory')->assertOk()
                ->assertViewHas('payload', fn ($payload) => $payload['items']['total'] === $activeBefore)
                ->assertSee('data-inventory-notice="inventory.notice.deleted"', false);
            $this->get('/inventory?q='.$code)->assertOk()->assertViewHas('payload', fn ($payload) => $payload['items']['total'] === 0);
            $this->get('/inventory?q='.$code)->assertOk()->assertDontSee('data-inventory-notice="inventory.notice.deleted"', false);
            foreach (["/inventory/$code", "/inventory/$code/edit", "/inventory/$code/label"] as $path) {
                $this->get($path)->assertNotFound();
            }
            $this->put("/inventory/$code", array_replace($data, ['status' => 'available']))->assertNotFound();
            $this->patch("/inventory/$code/availability", ['status' => 'available'])->assertNotFound();
            $this->delete("/inventory/$code")->assertNotFound();
            $this->assertSame($code, InventoryItem::withTrashed()->where('name', $name)->firstOrFail()->item_code);
        });
    }

    public function test_two_same_design_pieces_get_distinct_codes_and_are_searchable(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->where('code', '16P')->firstOrFail();
            $name = 'Synthetic '.Str::random(12);
            $data = [
                'name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '1', 'pae' => '2', 'yway' => '3.25',
            ];
            $this->post('/inventory', $data)->assertRedirect();
            $this->post('/inventory', $data)->assertRedirect();
            $items = InventoryItem::query()->where('name', $name)->where('created_by', $user->id)->get();
            $this->assertCount(2, $items);
            $this->assertNotSame($items[0]->item_code, $items[1]->item_code);
            $this->assertSame(14725, (int) $items[0]->gross_weight_hundredths);
            $this->assertSame('available', $items[0]->status);
            $this->get('/inventory/'.$items[0]->item_code)->assertOk()->assertViewHas('screen', 'inventory-detail');
            $this->get('/inventory/'.$items[0]->item_code.'/label')->assertOk()
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertSee($items[0]->item_code);
            $this->get('/inventory?q='.$items[0]->item_code)->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 1);
            $this->get('/inventory?q='.urlencode($name).'&category=ring&grade='.$grade->id)
                ->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 2);
            $this->get('/inventory?category=necklace&q='.urlencode($name))
                ->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 0);
        });
    }

    public function test_invalid_weight_never_creates_a_piece(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $before = InventoryItem::query()->count();
            $grade = PurityGrade::query()->firstOrFail();
            $this->post('/inventory', [
                'name' => 'Synthetic invalid', 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '0', 'pae' => '0', 'yway' => '0',
            ])->assertSessionHasErrors(['yway' => 'inventory.error.weightPositive']);
            $this->assertSame($before, InventoryItem::query()->count());

            $this->from('/inventory/register')->post('/inventory', [
                'name' => 'Synthetic invalid', 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '1', 'pae' => '2', 'yway' => '8',
            ])->assertRedirect('/inventory/register')
                ->assertSessionHasErrors(['yway' => 'inventory.error.yway'])
                ->assertSessionHas('_old_input.name', 'Synthetic invalid')
                ->assertSessionHas('_old_input.yway', '8');
            $this->assertSame($before, InventoryItem::query()->count());
        });
    }

    public function test_database_enforces_unique_code_and_grade_foreign_key(): void
    {
        $this->withFixture(function (User $user): void {
            $grade = PurityGrade::query()->firstOrFail();
            $fields = [
                'item_code' => 'JSS-'.strtoupper(Str::random(12)), 'name' => 'Synthetic', 'category' => 'ring',
                'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-15',
                'source' => 'purchased', 'gross_weight_hundredths' => 1,
                'status' => 'available', 'created_by' => $user->id,
            ];
            DB::table('inventory_items')->insert($fields);
            try {
                DB::table('inventory_items')->insert($fields);
                $this->fail('Duplicate code was accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23000', $e->getCode());
            }
            $fields['item_code'] = 'JSS-'.strtoupper(Str::random(12));
            $fields['purity_grade_id'] = 999999999;
            try {
                DB::table('inventory_items')->insert($fields);
                $this->fail('Unknown grade was accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23000', $e->getCode());
            }
        });
    }


    public function test_stone_set_inventory_preserves_unknown_and_zero_and_keeps_photos_private(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            \Illuminate\Support\Facades\Storage::fake('local');
            $grade = PurityGrade::query()->where('is_active', true)->firstOrFail();
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg==', true);
            $name = 'Synthetic pendant '.Str::uuid();
            $data = [
                'name' => $name, 'category' => 'pendant', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-20', 'source' => 'in_house',
                'kyattha' => '0', 'pae' => '7', 'yway' => '4.00',
                'piece_type' => 'stone_set', 'net' => ['pae' => '7', 'yway' => '0.52'],
                'gemstones' => [
                    ['type' => 'jade', 'quantity' => '1', 'value' => '0'],
                    ['type' => 'diamond', 'quantity' => '6', 'carats' => '0.12'],
                ],
            ];
            $this->post('/inventory', array_replace($data, ['net' => ['pae' => '8']]))
                ->assertSessionHasErrors(['net.yway' => 'inventory.gems.errorNetExceeds']);
            $this->post('/inventory', $data + [
                'cover' => 'new-1',
                'new_photos' => [
                    \Illuminate\Http\UploadedFile::fake()->createWithContent('front.png', $png),
                    \Illuminate\Http\UploadedFile::fake()->createWithContent('side.png', $png),
                ],
            ])->assertRedirect();
            $item = InventoryItem::query()->where('name', $name)->firstOrFail();
            $this->assertSame('stone_set', $item->piece_type);
            $this->assertEquals(5652, $item->net_gold_weight_hundredths);
            $this->assertSame(0, $item->gemstones[0]['value']);
            $this->assertNull($item->gemstones[1]['value']);
            $this->assertCount(2, $item->photos);
            $second = $item->photos[1];
            $this->assertTrue($second['cover']);
            $url = '/inventory/'.$item->item_code.'/photo/'.$second['id'];
            $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get('/inventory/'.$item->item_code.'/edit')->assertOk()->assertViewHas('payload',
                fn (array $payload) => $payload['item']['photos'][1]['url'] === $url);
            $this->getJson('/sales/inventory/'.$item->item_code)->assertOk()
                ->assertJsonPath('piece_type', 'stone_set')
                ->assertJsonPath('net.pae', 7)->assertJsonPath('net.yway', '0.52')
                ->assertJsonPath('gemstones.0.value', 0)->assertJsonPath('gemstones.1.value', null)
                ->assertJsonMissingPath('photos');
            $this->getJson('/sales/inventory?'.http_build_query(['q' => $item->item_code]))
                ->assertOk()->assertJsonPath('items.0.piece_type', 'stone_set');
            $this->put('/inventory/'.$item->item_code, $data + ['status' => 'available',
                'cover' => $item->photos[0]['id'], 'keep_photos' => [$item->photos[0]['id']],
            ])->assertRedirect();
            $this->assertCount(1, $item->fresh()->photos);
            $this->assertTrue($item->fresh()->photos[0]['cover']);
            $this->get($url)->assertNotFound();
        });
    }

    public function test_storefront_automatically_displays_available_inventory_with_valid_cover_photos(): void
    {
        $this->withFixture(function (User $user): void {
            $disk = \Illuminate\Support\Facades\Storage::fake('local');
            $grade = PurityGrade::query()->firstOrFail();
            $id = (string) Str::uuid();
            $cover = 'inventory-photos/'.$id.'.png';
            $disk->put($cover, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLbtAAAAABJRU5ErkJggg==', true));
            $records = [];
            foreach (['available', 'unavailable', 'sold', 'new', 'no-cover', 'missing-cover'] as $state) {
                $code = 'JSS-'.strtoupper(bin2hex(random_bytes(6)));
                $records[$state] = $code;
                DB::table('inventory_items')->insert([
                    'item_code' => $code, 'name' => 'Storefront fixture '.$state,
                    'category' => 'pendant', 'purity_grade_id' => $grade->id,
                    'intake_date' => '2026-12-21', 'source' => 'in_house',
                    'gross_weight_hundredths' => 1,
                    'status' => in_array($state, ['unavailable', 'sold'], true) ? $state : 'available',
                    'created_by' => $user->id,
                    'photos' => json_encode([['id' => $id,
                        'path' => $state === 'missing-cover' ? 'inventory-photos/'.Str::uuid().'.png' : $cover,
                        'cover' => $state !== 'no-cover']], JSON_THROW_ON_ERROR),
                ]);
            }
            $public = $records['available'];
            $new = $records['new'];
            config(['storefront.featured_codes' => $public, 'storefront.collection_codes' => $public,
                'storefront.collection_banner_code' => $public, 'storefront.contact_email' => 'not-an-email']);
            $this->get('/')->assertOk()->assertViewHas('featuredJewellery', fn (array $items): bool =>
                array_column($items, 'detailUrl') === ["/collections/$new", "/collections/$public"])
                ->assertViewHas('shopContact', fn (array $data): bool => $data['email'] === '')
                ->assertDontSee($cover);
            $this->get('/collections')->assertOk()->assertViewHas('isCollections', true)
                ->assertViewHas('collectionItems', fn (array $items): bool =>
                    array_column($items, 'detailUrl') === ["/collections/$public", "/collections/$new"])
                ->assertViewHas('collectionBanner', '/storefront/pear-cut-diamond-banner.webp')
                ->assertDontSee($cover);
            config(['storefront.collection_banner_code' => $records['sold'], 'storefront.contact_email' => 'shop@example.invalid']);
            $this->get('/collections')->assertOk()->assertViewHas('collectionBanner', null)
                ->assertViewHas('collectionItems', fn (array $items): bool =>
                    array_column($items, 'detailUrl') === ["/collections/$new", "/collections/$public"]);
            $this->get('/')->assertViewHas('shopContact', fn (array $data): bool => $data['email'] === 'shop@example.invalid');
            foreach ([$public, $new] as $code) {
                $this->get("/storefront/featured/$code/photo")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
                $this->get("/collections/$code/photo/cover")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
                $this->get("/collections/$code")->assertOk()->assertViewHas('productDetail', fn (array $data): bool => $data['code'] === $code)
                    ->assertDontSee($cover);
            }
            $this->assertSame([$new], array_keys(app(\App\Http\Controllers\StorefrontController::class)->orderablePieces([$new])));
            foreach (['unavailable', 'sold', 'no-cover', 'missing-cover'] as $state) {
                $code = $records[$state];
                $this->get("/storefront/featured/$code/photo")->assertNotFound();
                $this->get("/collections/$code/photo/cover")->assertNotFound();
                $this->get("/collections/$code")->assertNotFound();
                $this->assertSame([], app(\App\Http\Controllers\StorefrontController::class)->orderablePieces([$code]));
            }
            $this->get("/collections/$public/photo/detail")->assertNotFound();
            $this->get("/collections/$public/photo/private")->assertNotFound();
            $this->get("/collections/$public/photo/side")->assertNotFound();
            $extraId = (string) Str::uuid();
            $extra = 'inventory-photos/'.$extraId.'.png';
            $disk->put($extra, $disk->get($cover));
            $item = InventoryItem::query()->where('item_code', $public)->firstOrFail();
            $item->forceFill(['photos' => [...$item->photos, ['id' => $extraId, 'path' => $extra, 'cover' => false]]])->save();
            $this->get('/collections')->assertOk()->assertViewHas('collectionItems', fn (array $items): bool =>
                count($items) === 2 && $items[1]['detailPhoto'] === "/collections/$public/photo/detail");
            $this->get("/collections/$public/photo/detail")->assertOk();
            $sideId = (string) Str::uuid();
            $side = 'inventory-photos/'.$sideId.'.png';
            $disk->put($side, $disk->get($cover));
            $item->forceFill(['photos' => [...$item->photos, ['id' => $sideId, 'path' => $side, 'cover' => false]]])->save();
            $this->get("/collections/$public")->assertOk()->assertViewHas('productDetail', [
                'code' => $public, 'name' => 'Storefront fixture available', 'category' => 'pendant', 'stones' => [],
                'photos' => ["/collections/$public/photo/cover", "/collections/$public/photo/detail", "/collections/$public/photo/side"],
            ]);
            $this->get("/collections/$public/photo/side")->assertOk();
            $item->delete();
            $this->get("/collections/$public")->assertNotFound();
            $this->get("/collections/$public/photo/side")->assertNotFound();
            $this->get("/collections/$public/photo/cover")->assertNotFound();
            $this->get("/collections/$public/photo/detail")->assertNotFound();
            $this->get("/storefront/featured/$public/photo")->assertNotFound();
            $this->get('/')->assertOk()->assertViewHas('featuredJewellery',fn (array $items): bool =>
                array_column($items,'detailUrl') === ["/collections/$new"]);
            $this->get('/collections')->assertOk()->assertViewHas('collectionItems',fn (array $items): bool =>
                array_column($items,'detailUrl') === ["/collections/$new"]);
        });
    }

    private function withFixture(\Closure $check): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        foreach (['users', 'purity_grades', 'inventory_items'] as $table) {
            $engine = $db->selectOne('select ENGINE as storage_engine from information_schema.tables where table_schema = database() and table_name = ?', [$table]);
            $this->assertSame('InnoDB', $engine?->storage_engine);
        }

        $email = Str::uuid().'@example.invalid';
        $db->beginTransaction();
        try {
            $user = User::factory()->create(['email' => $email, 'password' => Str::random(40)]);
            $check($user);
        } finally {
            $db->rollBack();
        }
        $this->assertFalse(User::query()->where('email', $email)->exists());
    }
}
