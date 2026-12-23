<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\AdminOrderQuote;
use App\Services\CustomerInbox;
use App\Services\OrderDisplayReference;
use App\Services\ShopGoldRates;
use Carbon\CarbonImmutable;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminOrderQuoteTest extends TestCase
{
    public function test_admin_quotes_and_customer_reads_without_stock_hold(): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        foreach (['users','purity_grades','inventory_items','shop_daily_gold_rates','customer_order_requests','customer_order_quotes','jobs','notifications','sales'] as $table) {
            $this->assertSame('InnoDB', $db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?', [$table])->engine);
        }
        $this->get('/admin/orders')->assertRedirect('/admin/login');
        $db->beginTransaction();
        try {
            $queue = 'quote-test-'.Str::uuid();
            config(['queue.customer_notifications_queue'=>$queue,'queue.connections.database.connection'=>$db->getName(),'queue.failed.driver'=>'null','mail.default'=>'array']);
            $this->travelTo(CarbonImmutable::parse('2028-01-05 02:00:00','UTC'));
            $admin = User::factory()->create()->refresh();
            $admin->forceFill(['is_admin'=>true])->save();
            $owner = User::factory()->create(['name'=>'QA Quote Owner'])->refresh();
            $other = User::factory()->create()->refresh();
            $grade = $db->table('purity_grades')->insertGetId(['code'=>'QA-'.Str::random(8),'label_en'=>'Test','label_my'=>'Test','is_active'=>true]);
            $code = 'JSS-'.strtoupper(bin2hex(random_bytes(6)));
            $item = InventoryItem::unguarded(fn()=>InventoryItem::query()->create([
                'item_code'=>$code,'name'=>'Quote QA ring','category'=>'ring','intake_date'=>today(),'purity_grade_id'=>$grade,
                'source'=>'purchased','gross_weight_hundredths'=>140,'net_gold_weight_hundredths'=>128,'piece_type'=>'stone_set',
                'gemstones'=>[['type'=>'ruby','quantity'=>1,'value'=>100000]],'status'=>'available','created_by'=>$admin->id,
            ]));
            $ref = (string) Str::ulid();
            $id = $db->table('customer_order_requests')->insertGetId([
                'reference'=>$ref,'customer_id'=>$owner->id,'status'=>'requested',
                'pieces'=>json_encode([['code'=>$code,'name'=>'Quote QA ring','category'=>'ring','stones'=>['ruby']]],JSON_THROW_ON_ERROR),
                'contact_phone'=>'09900000000','fulfilment'=>'cod','delivery_city'=>config('storefront.delivery_city'),
                'delivery_address'=>'QA address','created_at'=>now(),'updated_at'=>now(),
            ]);
            $url='/admin/orders/'.$ref; $customerUrl='/account/orders/'.$ref;
            $this->actingAs($owner)->get($url)->assertForbidden();
            $this->actingAs($owner)->post($url.'/quote')->assertForbidden();
            $this->actingAs($admin)->get('/admin/orders?q='.OrderDisplayReference::fromId($id))->assertOk()->assertSee($owner->name);
            $filter = 'q='.OrderDisplayReference::fromId($id);
            $this->get('/admin/orders?group=attention&period=today&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 1 && $p['counts']['requested'] === 1);
            $this->get('/admin/orders?group=progress&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 0);
            $this->get('/admin/orders?group=attention&status=requested&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 1 && $p['status'] === 'requested');
            $quotes=app(AdminOrderQuote::class); $order=$db->table('customer_order_requests')->find($id);
            $input=['version'=>0,'pricing_key'=>$quotes->prepare($order)['key'],'discount'=>'12000','cod_confirmed'=>'1',
                'lines'=>[['code'=>$code,'wastage'=>64,'workmanship'=>'5000']]];
            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->assertNull($quotes::latest($id));
            app(ShopGoldRates::class)->saveDaily('2028-01-05',[['grade'=>$grade,'value'=>12800000]]);
            $input['pricing_key']=$quotes->prepare($order)['key'];
            $this->from($url)->post($url.'/quote',array_replace($input,['cod_confirmed'=>'0']))->assertSessionHasErrors('quote');
            app(ShopGoldRates::class)->saveDaily('2028-01-05',[['grade'=>$grade,'value'=>13000000]]);
            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->assertNull($quotes::latest($id));
            app(ShopGoldRates::class)->saveDaily('2028-01-05',[['grade'=>$grade,'value'=>12800000]]);

            $item->forceFill(['status'=>'sold'])->save();
            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->assertNull($quotes::latest($id));
            $item->forceFill(['status'=>'available'])->save();
            $item->forceFill(['net_gold_weight_hundredths'=>null])->save();
            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->assertNull($quotes::latest($id));
            $item->forceFill(['net_gold_weight_hundredths'=>128])->save();
            $this->from($url)->post($url.'/quote',array_replace($input,['discount'=>'300000']))->assertSessionHasErrors('quote');
            $this->assertNull($quotes::latest($id));
            $this->assertSame(0,$db->table('jobs')->where('queue',$queue)->count());

            $this->from($url)->post($url.'/quote',$input)->assertRedirect($url)->assertSessionHas('admin_order_quote_sent',true);
            $quote=$quotes::latest($id);
            $this->assertSame('2028-01-05 05:00:00',$quote->expires_at);
            $snap=json_decode($quote->snapshot,true,flags:JSON_THROW_ON_ERROR);
            $this->assertSame('128000',$snap['items'][0]['gold']);
            $this->assertSame('64000',$snap['items'][0]['wastage']);
            $this->assertSame('285000',$snap['total']);
            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->assertSame(1,$db->table('customer_order_quotes')->where('order_id',$id)->count());
            $this->assertSame(2,$db->table('jobs')->where('queue',$queue)->count());
            $this->assertSame('available',$item->fresh()->status);
            $this->assertFalse($db->table('sales')->where('cashier_id',$admin->id)->exists());
            app('queue.worker')->runNextJob('database',$queue,new WorkerOptions(sleep:0));
            $this->assertSame(1,$owner->notifications()->where('type',CustomerInbox::QUOTE_READY)->count());
            $this->assertCount(0,Mail::mailer('array')->getSymfonyTransport()->messages());
            app('queue.worker')->runNextJob('database',$queue,new WorkerOptions(sleep:0));
            $this->assertCount(1,Mail::mailer('array')->getSymfonyTransport()->messages());
            (new \App\Jobs\DeliverCustomerQuote((int)$quote->id))->handle();
            $this->assertCount(1,Mail::mailer('array')->getSymfonyTransport()->messages());
            $this->assertNotNull($quotes::latest($id)->email_sent_at);
            $this->assertSame($ref,$owner->notifications()->where('type',CustomerInbox::QUOTE_READY)->sole()->data['reference']);
            $this->actingAs($admin)->get('/admin/orders?group=progress&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 1 && $p['counts']['quoted'] === 1);
            $this->get('/admin/orders?group=closed&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 0);
            $this->actingAs($other)->get($customerUrl)->assertNotFound();
            $this->actingAs($owner)->get($customerUrl)->assertOk()->assertSee('Quote ready')->assertSee('285,000 MMK');
            $expiry = app(\App\Services\QuoteExpiryNotifications::class);
            $this->travel(179)->minutes();
            $this->assertSame(0, $expiry->queueDue($owner->id));
            $this->travel(1)->minutes(); // exact three-hour boundary
            $this->assertSame(1, $expiry->queueDue($owner->id));
            $this->assertSame(0, $expiry->queueDue($owner->id));
            $this->assertSame(1, $db->table('jobs')->where('queue', $queue)->count());
            $this->assertSame(0, $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->count());
            $this->assertNotNull($quotes::latest($id)->expiry_notification_queued_at);
            app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            $notice = $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->sole();
            $this->assertSame($ref, $notice->data['reference']);
            $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
            $this->assertSame('quoted', $db->table('customer_order_requests')->find($id)->status);
            $this->assertSame('available', $item->fresh()->status);
            $this->assertFalse($db->table('customer_order_acceptances')->where('order_id', $id)->exists());
            $this->get($customerUrl)->assertSee('Quote expired')->assertSee('Request a new quote');
            $this->actingAs($other)->post('/account/notifications/'.$notice->id.'/open')->assertNotFound();
            $this->actingAs($owner)->post('/account/notifications/'.$notice->id.'/open')->assertRedirect($customerUrl);
            $this->assertNotNull($notice->fresh()->read_at);
            $input['version']=1;
            $this->actingAs($admin)->get('/admin/orders?status=expired')->assertOk()->assertSee($owner->name);
            $this->get('/admin/orders?status=requested')->assertOk()->assertDontSee($owner->name);
            $this->get('/admin/orders?group=closed&status=expired&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 1 && $p['counts']['expired'] === 1);
            $this->get('/admin/orders?group=progress&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 0);
            $this->get('/admin/orders?group=attention&status=expired&'.$filter)->assertOk()
                ->assertViewHas('payload', fn ($p) => $p['orders']->total() === 0 && $p['status'] === null);

            $this->from($url)->post($url.'/quote',$input)->assertSessionHasErrors('quote');
            $this->actingAs($other)->post($customerUrl.'/request-new-quote',['version'=>1])->assertNotFound();
            $this->actingAs($owner)->post($customerUrl.'/request-new-quote',['version'=>1])
                ->assertRedirect($customerUrl)->assertSessionHas('quote_renewal','requested');
            $this->assertSame('requested',$db->table('customer_order_requests')->find($id)->status);
            $this->assertSame(1,$db->table('customer_order_requests')->where('customer_id',$owner->id)->count());
            $this->assertSame(1,$db->table('customer_order_quotes')->where('order_id',$id)->count());
            $this->post($customerUrl.'/request-new-quote',['version'=>1])->assertSessionHas('quote_renewal','already');
            $this->actingAs($admin)->get('/admin/orders?status=requested')->assertOk()->assertSee($owner->name);
            $this->from($url)->post($url.'/quote',$input)->assertRedirect($url)->assertSessionHas('admin_order_quote_sent');
            $this->assertSame(2,(int)$quotes::latest($id)->version);
            $this->assertSame($quote->snapshot,$db->table('customer_order_quotes')->find($quote->id)->snapshot);
            $second = $quotes::latest($id);
            $this->assertNull($second->expiry_notification_queued_at);
            $this->assertSame(0, $expiry->queueDue($owner->id));
            // Process the renewed quote's normal notification and quote email.
            for ($i = 0; $i < 2; $i++) app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            $this->travel(3)->hours();
            $this->assertSame(1, $expiry->queueDue($owner->id));
            $this->assertSame(0, $expiry->queueDue($owner->id));
            app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            $this->assertSame(2, $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->count());
            // A retry for the expired quote uses the same id and does not reset read state.
            (new \App\Jobs\RecordCustomerNotification($owner->id, CustomerInbox::QUOTE_EXPIRED, $ref, (int) $second->id))->handle();
            $this->assertSame(2, $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->count());
            $this->actingAs($owner)->post($customerUrl.'/request-new-quote', ['version'=>2])->assertSessionHas('quote_renewal','requested');
            $this->assertSame(0, $expiry->queueDue($owner->id));
            // A quote renewed before its expiry job runs must not emit a stale notice.
            $input['version'] = 2;
            $this->actingAs($admin)->post($url.'/quote', $input)->assertSessionHas('admin_order_quote_sent');
            for ($i = 0; $i < 2; $i++) app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            $this->travel(3)->hours();
            $this->assertSame(1, $expiry->queueDue($owner->id));
            $this->actingAs($owner)->post($customerUrl.'/request-new-quote', ['version'=>3])->assertSessionHas('quote_renewal','requested');
            app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
            $this->assertSame(2, $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->count());

            // Accepted quotes are never expired by this notice scheduler.
            $input['version'] = 3;
            $this->actingAs($admin)->post($url.'/quote', $input)->assertSessionHas('admin_order_quote_sent');
            app(\App\Services\AcceptCustomerQuote::class)->accept($owner, $ref, 4);
            $this->travel(3)->hours();
            $this->assertSame(0, $expiry->queueDue($owner->id));
            $this->assertSame('accepted', $db->table('customer_order_requests')->find($id)->status);
            $this->assertSame(2, $owner->notifications()->where('type', CustomerInbox::QUOTE_EXPIRED)->count());
        } finally {
            $this->travelBack();
            $db->rollBack();
        }
    }
}
