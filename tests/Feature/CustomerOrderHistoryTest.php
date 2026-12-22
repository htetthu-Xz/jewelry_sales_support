<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CustomerInbox;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CustomerOrderHistoryTest extends TestCase
{
    public function test_customer_owns_order_history_and_inbox_and_reads_updates_after_queue_runs(): void
    {
        $this->get('/account/orders')->assertRedirect('/login');
        $this->post('/account/notifications/'.str_repeat('a', 64).'/open')->assertRedirect('/login');

        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        foreach (['users', 'customer_order_requests', 'jobs', 'notifications'] as $table) {
            $this->assertSame('InnoDB', $db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?', [$table])->engine);
        }

        $db->beginTransaction();
        try {
            $owner = User::factory()->create()->refresh();
            $other = User::factory()->create()->refresh();
            $admin = User::factory()->create()->refresh();
            $admin->forceFill(['is_admin' => true])->save();

            $reference = (string) Str::ulid();
            $orderUrl = '/account/orders/'.$reference;
            $orderId = $db->table('customer_order_requests')->insertGetId([
                'reference' => $reference, 'customer_id' => $owner->id, 'status' => 'requested',
                'pieces' => json_encode([['code' => 'JSS-000000000000', 'name' => 'Order history QA ring', 'category' => 'ring', 'stones' => ['ruby']]], JSON_THROW_ON_ERROR),
                'contact_phone' => '09900000000', 'fulfilment' => 'pickup', 'created_at' => now(), 'updated_at' => now(),
            ]);

            $code = \App\Services\OrderDisplayReference::fromId($orderId);
            $this->assertMatchesRegularExpression('/^SN-[0-9A-HJKMNP-TV-Z]{8}$/D', $code);
            $this->actingAs($admin)->get('/account/orders')->assertForbidden();
            $this->actingAs($other)->get('/account/orders')->assertOk()->assertDontSee($reference);
            $this->get($orderUrl)->assertNotFound();

            $this->actingAs($owner)->get('/account')->assertOk()->assertSee('My Orders')->assertDontSee('class="co-count-link"', false);
            $this->get($orderUrl)->assertOk()->assertSeeText($code)->assertDontSeeText($reference)->assertSee('Order history QA ring')
                ->assertSee('Awaiting quote')->assertSee('No payment is due yet.')->assertDontSee('09900000000');
            $this->get('/account/orders?lang=my')->assertOk()->assertSee('ကျွန်ုပ်၏ အော်ဒါများ')->assertSeeText($code);
            $this->get('/account?lang=en')->assertOk()->assertDontSee('data-unread-count=', false);

            $queue = 'storefront-inbox-test-'.Str::uuid();
            config([
                'queue.default' => 'database',
                'queue.customer_notifications_queue' => $queue,
                'queue.connections.database.connection' => $db->getName(),
                'queue.failed.driver' => 'null',
            ]);
            foreach ([CustomerInbox::ORDER_RECEIVED, CustomerInbox::ORDER_RECEIVED, CustomerInbox::EMAIL_VERIFIED] as $kind) {
                CustomerInbox::enqueue($owner, $kind, $kind === CustomerInbox::ORDER_RECEIVED ? $reference : null);
            }
            $this->assertSame(3, $db->table('jobs')->where('queue', $queue)->count());
            $this->assertSame(0, $owner->notifications()->count());
            for ($i = 0; $i < 3; $i++) {
                app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            }
            $this->assertSame(2, $owner->notifications()->count());
            $this->get('/account')->assertSee('data-unread-count="2"', false)->assertSee('Quote request received');

            $orderNotification = $owner->notifications()->where('type', CustomerInbox::ORDER_RECEIVED)->sole();
            $action = '/account/notifications/'.$orderNotification->id.'/open';
            $this->actingAs($other)->post($action)->assertNotFound();
            $this->actingAs($admin)->post($action)->assertForbidden();
            $this->assertNull($orderNotification->fresh()->read_at);

            $this->actingAs($owner)->post($action)->assertRedirect($orderUrl);
            $this->assertNotNull($orderNotification->fresh()->read_at);
            $this->get($orderUrl)->assertSee('data-unread-count="1"', false);
        } finally {
            $db->rollBack();
        }
    }
}
