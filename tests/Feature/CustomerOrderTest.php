<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    public function test_order_endpoints_require_customer_login(): void
    {
        $code = 'JSS-AABBCCDDEEFF';
        $this->get('/order/review')->assertRedirect('/login');
        $this->post('/order/pieces/'.$code)->assertRedirect('/login');
        $this->delete('/order/pieces/'.$code)->assertRedirect('/login');
        $this->post('/order/review')->assertRedirect('/login');
        $this->actingAs((new User)->forceFill(['id' => 1, 'is_admin' => true]));
        $this->get('/order/review')->assertForbidden();
        $this->post('/order/pieces/'.$code)->assertForbidden();
    }

    public function test_review_only_persists_valid_verified_requests_and_does_not_reserve_stock(): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        foreach (['users', 'inventory_items', 'customer_order_requests'] as $table) {
            $this->assertSame('InnoDB', $db->selectOne('select ENGINE as engine from information_schema.tables where table_schema = database() and table_name = ?', [$table])->engine);
        }

        Storage::fake('local');
        $photo = 'inventory-photos/'.Str::uuid().'.webp';
        Storage::disk('local')->put($photo, 'isolated placeholder');
        $codes = array_map(fn () => 'JSS-'.strtoupper(bin2hex(random_bytes(6))), range(1, 2));
        config()->set('storefront.collection_codes', implode(',', $codes));
        $email = Str::uuid().'@example.invalid';
        $db->beginTransaction();
        try {
            $customer = User::factory()->unverified()->create(['email' => $email])->refresh();
            $this->actingAs($customer);
            foreach ($codes as $code) {
                InventoryItem::unguarded(fn () => InventoryItem::query()->create([
                    'item_code' => $code,
                    'name' => 'Synthetic piece',
                    'category' => 'ring',
                    'purity_grade_id' => $db->table('purity_grades')->where('code', '16P')->value('id'),
                    'intake_date' => today(),
                    'source' => 'purchased',
                    'gross_weight_hundredths' => 100,
                    'status' => 'available',
                    'created_by' => $customer->id,
                    'photos' => [['cover' => true, 'path' => $photo]],
                ]));
                $this->post('/order/pieces/'.$code)->assertRedirect('/collections/'.$code);
            }
            $this->post('/order/pieces/'.$codes[0])->assertSessionHas('customer.order_selection', $codes);
            $this->get('/order/review')->assertOk()->assertSee('Request quote')
                ->assertDontSee('Verify your email to place an order.');
            $this->post('/order/review', ['phone' => '09900000000', 'fulfilment' => 'pickup'])
                ->assertRedirect('/order/review')->assertSessionHas('customer_order_verification_required', true)
                ->assertSessionHas('customer.order_selection', $codes)->assertSessionHas('_old_input.phone', '09900000000');
            $this->get('/order/review')->assertOk()->assertSee('Verify your email to place an order.')
                ->assertSee('ca-public-toast--error')->assertDontSee('Resend verification link');
            $this->get('/account')->assertOk()->assertSee('Resend verification link');
            $this->assertFalse($db->table('customer_order_requests')->where('customer_id', $customer->id)->exists());

            $customer->markEmailAsVerified();
            $this->get('/account')->assertOk()->assertDontSee('Resend verification link');
            $this->from('/order/review')->post('/order/review', [
                'phone' => '09', 'fulfilment' => 'cod', 'delivery_city' => 'Not the service city',
            ])->assertRedirect('/order/review')->assertSessionHasErrors(['phone', 'delivery_city', 'address']);

            InventoryItem::query()->where('item_code', $codes[0])->update(['status' => 'unavailable']);
            $this->get('/order/review')->assertSee('No longer available');
            $this->from('/order/review')->post('/order/review', ['phone' => '09900000000', 'fulfilment' => 'pickup'])
                ->assertSessionHasErrors('pieces')->assertSessionHas('customer.order_selection', $codes);
            InventoryItem::query()->where('item_code', $codes[0])->update(['status' => 'available']);

            $this->post('/order/review', [
                'phone' => '09900000000', 'fulfilment' => 'pickup', 'address' => 'Do not save pickup address',
            ])->assertRedirect('/order/review')->assertSessionMissing('customer.order_selection');
            $order = $db->table('customer_order_requests')->where('customer_id', $customer->id)->sole();
            $this->assertSame('requested', $order->status);
            $this->assertSame($codes, array_column(json_decode($order->pieces, true, flags: JSON_THROW_ON_ERROR), 'code'));
            $this->assertNull($order->delivery_address);
            $this->assertSame(count($codes), InventoryItem::query()->whereIn('item_code', $codes)->where('status', 'available')->count());

            $this->from('/order/review')->post('/order/review', ['phone' => '09900000000', 'fulfilment' => 'pickup'])
                ->assertSessionHasErrors('pieces');
            $this->assertSame(1, $db->table('customer_order_requests')->where('customer_id', $customer->id)->count());

            $this->post('/order/pieces/'.$codes[0])->assertRedirect('/collections/'.$codes[0]);
            $this->post('/order/review', ['phone' => '09900000000', 'fulfilment' => 'pickup'])
                ->assertRedirect('/order/review')->assertSessionHas('customer_order_duplicate', ['Synthetic piece'])
                ->assertSessionHas('customer.order_selection', [$codes[0]])->assertSessionHas('_old_input.phone', '09900000000');
            $this->get('/order/review')->assertSee('You already have a pending quote request for:')
                ->assertSee('ca-public-toast--error');
            $this->assertSame(1, $db->table('customer_order_requests')->where('customer_id', $customer->id)->count());

            $this->actingAs(User::factory()->create()->refresh())
                ->withSession(['customer.order_selection' => [$codes[0]]])
                ->post('/order/review', ['phone' => '09900000000', 'fulfilment' => 'pickup'])
                ->assertRedirect('/order/review')->assertSessionHas('customer_order_submitted');
        } finally {
            $db->rollBack();
        }
        $this->assertFalse(User::query()->where('email', $email)->exists());
    }
}
