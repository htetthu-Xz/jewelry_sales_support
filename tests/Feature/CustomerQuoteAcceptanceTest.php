<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\AdminOrderQuote;
use App\Services\ShopGoldRates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CustomerQuoteAcceptanceTest extends TestCase
{
    public function test_reference_reserves_all_or_none_and_prevents_counter_sale(): void
    {
        $db=DB::connection();
        $this->assertSame('mysql',$db->getDriverName());$this->assertSame('127.0.0.1',$db->getConfig('host'));
        $this->assertSame(3306,(int)$db->getConfig('port'));$this->assertSame('jewelry_sales',$db->selectOne('select database() as db')->db);
        foreach(['users','purity_grades','inventory_items','shop_daily_gold_rates','shop_receipt_profiles','customer_order_requests','customer_order_quotes','customer_order_acceptances','customer_order_holds','customer_order_cod_deliveries','sales','sale_pieces','sale_payments'] as $table) {
            $this->assertSame('InnoDB',$db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?',[$table])->engine);
        }
        $this->travelTo(CarbonImmutable::parse('2028-01-05 02:00:00','UTC'));
        $db->beginTransaction();
        try {
            Storage::fake('local');
            $cover='inventory-photos/'.Str::uuid().'.webp';
            Storage::disk('local')->put($cover,'fixture');
            $admin=User::factory()->create()->refresh();$admin->forceFill(['is_admin'=>true])->save();
            $a=User::factory()->create()->refresh();$b=User::factory()->create()->refresh();
            $grade=$db->table('purity_grades')->insertGetId(['code'=>'QA-'.Str::random(8),'label_en'=>'QA','label_my'=>'QA','is_active'=>true]);
            $items=collect(range(1,14))->map(fn($i)=>InventoryItem::unguarded(fn()=>InventoryItem::query()->create([
                'item_code'=>'JSS-'.strtoupper(bin2hex(random_bytes(6))),'name'=>'Fixture piece '.$i,'category'=>'ring',
                'intake_date'=>today(),'purity_grade_id'=>$grade,'source'=>'purchased','gross_weight_hundredths'=>128,
                'piece_type'=>'plain_gold','status'=>'available','created_by'=>$admin->id,'photos'=>[['id'=>Str::uuid()->toString(),'cover'=>true,'path'=>$cover]],
            ])))->values();
            config(['storefront.collection_codes'=>$items->pluck('item_code')->implode(',')]);
            $quote=function(User $customer,array $which,string $fulfilment='pickup',int $hours=3) use($db,$items,$admin,$grade): array {
                $ref=(string)Str::ulid();
                $codes=collect($which)->map(fn($i)=>$items[$i]);
                $pieces=$codes->map(fn($item)=>['code'=>$item->item_code,'name'=>$item->name,'category'=>'ring','stones'=>[]])->all();
                $id=$db->table('customer_order_requests')->insertGetId([
                    'customer_id'=>$customer->id,'reference'=>$ref,'status'=>'quoted','pieces'=>json_encode($pieces,JSON_THROW_ON_ERROR),
                    'fulfilment'=>$fulfilment,'contact_phone'=>'09900000000','created_at'=>now(),'updated_at'=>now(),
                ]);
                $lines=$codes->map(fn($item)=>[
                    'inventoryId'=>$item->id,'code'=>$item->item_code,'name'=>$item->name,'purity'=>$grade,'goldWeight'=>'128','composition'=>[],
                    'rate'=>'12500000','rateSource'=>'shop','gold'=>'125000','wastageWeight'=>0,'wastage'=>'0','workmanship'=>'0','gemstone'=>'0','total'=>'125000',
                ])->all();
                $db->table('customer_order_quotes')->insert([
                    'order_id'=>$id,'issued_by'=>$admin->id,'version'=>1,'issued_at'=>now(),'expires_at'=>now()->addHours($hours),
                    'snapshot'=>json_encode(['rateDate'=>'2028-01-05','items'=>$lines,'total'=>(string)(125000*count($which)),'discount'=>'0','subtotal'=>(string)(125000*count($which))],JSON_THROW_ON_ERROR),
                ]);
                return ['/account/orders/'.$ref,$id];
            };
            [$one,$oneId]=$quote($a,[0]);
            [$overlap,$overlapId]=$quote($b,[0,1]);
            [$counter,$counterId]=$quote($b,[2]);
            [$cod,$codId]=$quote($a,[3],'cod');
            [$expired,$expiredId]=$quote($b,[1],'pickup',0);
            $this->get($one)->assertRedirect('/login');
            $this->actingAs($b)->post($one.'/accept',['version'=>1])->assertNotFound();
            $this->get($expired)->assertSee('Quote expired')->assertDontSee('Accept quote');
            $this->post($expired.'/accept',['version'=>1])->assertRedirect($expired)->assertSessionHasErrors(['accept_quote'=>'expired']);

            $this->actingAs($a)->get($one)->assertSee('Accept quote');
            $this->post($one.'/accept',['version'=>2])->assertRedirect($one)->assertSessionHasErrors(['accept_quote'=>'changed']);
            $this->post($one.'/accept',['version'=>1])->assertRedirect($one)->assertSessionHas('quote_accepted',true);
            $this->get($one)->assertSee('Order voucher')->assertSee('Unpaid')->assertSee('125,000 MMK')->assertSee('Payment due')->assertDontSee('Accept quote');
            $acceptance=$db->table('customer_order_acceptances')->where('order_id',$oneId)->sole();
            $this->assertSame('2028-01-06 02:00:00',$acceptance->due_at);
            $this->post($one.'/accept',['version'=>1])->assertRedirect($one)->assertSessionHas('quote_accepted',false);
            $this->assertSame(1,$db->table('customer_order_acceptances')->where('order_id',$oneId)->count());
            $this->assertSame('available',$items[0]->fresh()->status);
            $this->get('/collections/'.$items[0]->item_code)->assertOk();
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[0]->id)->exists());
            $this->actingAs($b)->post($overlap.'/accept',['version'=>1])->assertRedirect($overlap);
            $this->actingAs($admin)->patch('/shop-settings/wallets', [
                'wavepay_name'=>'QA Wave', 'wavepay_number'=>'QA-WAVE', 'kbzpay_name'=>'QA KBZ', 'kbzpay_number'=>'QA-KBZ',
            ])->assertRedirect('/shop-settings');
            $first=['method'=>'wavepay','merchant_key'=>hash('sha256',json_encode(\App\Services\ShopWalletAccounts::all()['wavepay'])),'transaction_reference'=>'QA'.Str::random(20)];
            $this->actingAs($a)->post($one.'/pickup-payment',$first)->assertRedirect($one);
            $this->assertTrue($db->table('customer_order_holds')->where('inventory_item_id',$items[0]->id)->exists());
            $this->get('/collections/'.$items[0]->item_code)->assertNotFound();
            $heldCode = $items[0]->item_code;
            $this->get('/collections')->assertViewHas('collectionItems', fn ($cards) => !in_array('/collections/'.$heldCode, array_column($cards,'detailUrl'), true));
            $this->get('/')->assertViewHas('featuredJewellery', fn ($cards) => !in_array('/collections/'.$heldCode, array_column($cards,'detailUrl'), true));
            $this->post('/order/pieces/'.$heldCode)->assertNotFound();

            $this->actingAs($b)->get($overlap)->assertSee('Payment is unavailable')->assertDontSee('Submit payment reference');
            $this->from($overlap)->post($overlap.'/pickup-payment',array_merge($first,['transaction_reference'=>'QA'.Str::random(20)]))->assertSessionHasErrors('payment');
            $this->assertTrue($db->table('customer_order_acceptances')->where('order_id',$overlapId)->exists());
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[1]->id)->exists());
            $this->assertSame(0,$db->table('sales')->where('cashier_id',$admin->id)->count());

            app(ShopGoldRates::class)->saveDaily('2028-01-05',[['grade'=>$grade,'value'=>12000000]]);
            $profile=app(\App\Services\ShopReceiptProfile::class);
            if(! $profile->current()) $profile->save(['name'=>'Fixture shop']);
            $sale=fn($item)=>[
                'request_id'=>(string)Str::uuid(),'rate_date'=>'2028-01-05','discount'=>'0','expected_total'=>'120000',
                'payment'=>['method'=>'cash','received'=>'120000'],
                'items'=>[['code'=>$item->item_code,'grade'=>$grade,'gross'=>128,'wastage'=>0,'workmanship'=>'0','rate'=>'12000000','source'=>'shop']],
            ];
            $this->actingAs($admin)->postJson('/sales/checkout',$sale($items[0]))->assertConflict()->assertJson(['reason'=>'stock']);
            $this->get('/inventory/'.$items[0]->item_code.'/edit')->assertConflict();
            $this->patch('/inventory/'.$items[0]->item_code.'/availability',['status'=>'unavailable'])->assertConflict();
            $this->delete('/inventory/'.$items[0]->item_code)->assertConflict();
            $this->actingAs($b)->post($counter.'/accept',['version'=>1])->assertRedirect($counter);
            [$staleCounter,$staleCounterId]=$quote($a,[2]);
            $this->actingAs($admin)->postJson('/sales/checkout',$sale($items[2]))->assertOk();
            $this->assertSame('sold',$items[2]->fresh()->status);
            $this->assertSame('stock_closed',$db->table('customer_order_requests')->find($counterId)->status);
            $this->actingAs($b)->get($counter)->assertSee('Pieces sold')->assertDontSee('Submit payment reference');
            $this->actingAs($a)->post($staleCounter.'/accept',['version'=>1])->assertRedirect($staleCounter)->assertSessionHasErrors(['accept_quote'=>'stock']);
            $this->assertFalse($db->table('customer_order_acceptances')->where('order_id',$staleCounterId)->exists());

            $this->actingAs($a)->post($cod.'/accept',['version'=>1])->assertRedirect($cod);
            $this->get($cod)->assertSee('Delivery due')->assertSee('Pay in cash on delivery')->assertDontSee('Payment due')
                ->assertSee('125,000 MMK');
            $this->assertSame('2028-01-06 02:00:00',$db->table('customer_order_acceptances')->where('order_id',$codId)->sole()->due_at);
            $this->travel(24)->hours();
            $this->get($one)->assertSee('Checking payment');
            $this->actingAs($b)->get($overlap)->assertSee('Order closed.')->assertDontSee('Submit payment reference');
            $this->assertSame('payment_closed',$db->table('customer_order_requests')->find($overlapId)->status);
            $this->actingAs($a);
            $this->get($cod)->assertSee('Delivery overdue');
            $detail=str_replace('/account/','/admin/',$cod);
            $this->get($detail.'/delivery-slip')->assertForbidden();
            $this->actingAs($b)->get($cod)->assertNotFound();
            $this->actingAs($admin)->get($detail.'/delivery-slip')->assertOk()->assertSee('UNPAID')->assertSee('125,000 MMK');
            $this->post($detail.'/complete-cod',['amount'=>'125000'])->assertRedirect($detail)->assertSessionHasErrors('cod');
            $this->post($detail.'/dispatch')->assertRedirect($detail)->assertSessionHas('cod_notice','dispatched');
            $this->post($detail.'/dispatch')->assertRedirect($detail);
            $this->assertSame(1,$db->table('sales')->where('cashier_id',$admin->id)->count());
            $this->assertSame('available',$items[3]->fresh()->status);
            $this->post($detail.'/complete-cod',['amount'=>'124999'])->assertRedirect($detail)->assertSessionHasErrors('cod');
            $this->post($detail.'/complete-cod',['amount'=>'125000'])->assertRedirect($detail)->assertSessionHas('cod_notice','delivered');
            $this->post($detail.'/complete-cod',['amount'=>'125000'])->assertRedirect($detail);
            $this->assertSame(2,$db->table('sales')->where('cashier_id',$admin->id)->count());
            $this->assertSame('sold',$items[3]->fresh()->status);
            $codAcceptance=$db->table('customer_order_acceptances')->where('order_id',$codId)->sole();
            $this->assertSame('2028-01-06 02:00:00',$codAcceptance->due_at);
            $this->assertFalse($db->table('customer_order_holds')->where('acceptance_id',$codAcceptance->id)->exists());
            $delivery=$db->table('customer_order_cod_deliveries')->where('acceptance_id',$codAcceptance->id)->sole();
            $receipt=$db->table('sales')->find($delivery->sale_id);
            $this->assertSame('125000',(string) $receipt->total_mmk);
            $this->assertSame('2028-01-05',$receipt->rate_date);
            $this->assertSame(1,$db->table('sale_payments')->where('sale_id',$receipt->id)->count());
            $this->get($detail.'/delivery-slip')->assertNotFound();
            $this->get('/sales/history/receipts/'.$receipt->receipt_code)->assertOk()
                ->assertViewHas('payload', fn ($payload) => $payload['channel'] === 'online' && $payload['fulfilment'] === 'delivery');
            $walkIn = $db->table('sales')->where('cashier_id',$admin->id)->where('id','!=',$receipt->id)->sole();
            $this->get('/sales/history/receipts/'.$walkIn->receipt_code)->assertOk()
                ->assertViewHas('payload', fn ($payload) => $payload['channel'] === 'in_store' && $payload['fulfilment'] === 'counter');
            $customerReceipt = $this->actingAs($a)->get($cod)->assertSee('Paid receipt')->assertSee($receipt->receipt_code)
                ->assertSee('Print paid receipt')->assertSee('data-storefront-paid-receipt', false)->assertDontSee('Amount due');
            $this->assertSame(app(\App\Services\SaleReceiptPayload::class)->fromSale($receipt), $customerReceipt->viewData('paid'));
            $this->actingAs($b)->get($cod)->assertNotFound();

            $this->assertTrue($db->table('customer_order_holds')->where('inventory_item_id',$items[0]->id)->exists());
            $this->assertFalse($db->table('customer_order_acceptances')->where('order_id',$expiredId)->exists());

            $oneAttempt=$db->table('customer_order_wallet_attempts')->where('acceptance_id',$acceptance->id)->sole();
            $oneAdmin=str_replace('/account/','/admin/',$one);
            $this->actingAs($admin)->post($oneAdmin.'/pickup-review',['attempt_id'=>$oneAttempt->id,'decision'=>'reject','reason'=>'No merchant funds','no_funds'=>'1'])->assertRedirect($oneAdmin);
            $this->assertSame('payment_closed',$db->table('customer_order_requests')->find($oneId)->status);
            $this->assertFalse($db->table('customer_order_holds')->where('acceptance_id',$acceptance->id)->exists());

            // Fresh pickup fixtures, including an immutable multi-piece wallet sale.
            $this->travelTo(CarbonImmutable::parse('2028-01-05 02:00:00','UTC'));
            $this->actingAs($admin)->patch('/shop-settings/wallets', [
                'wavepay_name'=>'QA Wave', 'wavepay_number'=>'QA-WAVE', 'kbzpay_name'=>'QA KBZ', 'kbzpay_number'=>'QA-KBZ',
            ])->assertRedirect('/shop-settings');
            $accounts=\App\Services\ShopWalletAccounts::all();
            [$wallet,$walletId]=$quote($a,[4,5]);
            [$cash,$cashId]=$quote($a,[6]);
            [$late,$lateId]=$quote($b,[7]);
            $walletAdmin=str_replace('/account/','/admin/',$wallet);
            $cashAdmin=str_replace('/account/','/admin/',$cash);
            $lateAdmin=str_replace('/account/','/admin/',$late);
            $this->actingAs($a)->post($wallet.'/accept',['version'=>1])->assertRedirect($wallet);
            $this->post($cash.'/accept',['version'=>1])->assertRedirect($cash);
            $this->actingAs($b)->post($late.'/accept',['version'=>1])->assertRedirect($late);
            $this->travel(1)->hours();
            [$competitor,$competitorId]=$quote($b,[4]);
            $this->actingAs($b)->post($competitor.'/accept',['version'=>1])->assertRedirect($competitor);
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[4]->id)->exists());
            $ref='QA'.Str::random(20);
            $details=['method'=>'wavepay','merchant_key'=>hash('sha256',json_encode($accounts['wavepay'])),'transaction_reference'=>$ref];
            $this->post($wallet.'/pickup-payment',$details)->assertNotFound();
            $this->actingAs($a)->get($wallet)->assertSee('Choose payment method')->assertSee('WavePay')->assertSee('KBZPay');
            $this->post($wallet.'/pickup-payment',$details)->assertRedirect($wallet);
            $this->from($wallet)->post($wallet.'/pickup-payment',$details)->assertSessionHasErrors('payment');
            $walletAcceptance=$db->table('customer_order_acceptances')->where('order_id',$walletId)->sole();
            $attempt=$db->table('customer_order_wallet_attempts')->where('acceptance_id',$walletAcceptance->id)->sole();
            $this->actingAs($b)->from($late)->post($late.'/pickup-payment',$details)->assertSessionHasErrors('payment');
            $this->actingAs($admin)->from($walletAdmin)->post($walletAdmin.'/pickup-cash',['amount'=>'250000'])->assertSessionHasErrors('payment');
            $this->from($walletAdmin)->post($walletAdmin.'/pickup-review',['attempt_id'=>$attempt->id,'decision'=>'verify','amount'=>'249999'])->assertSessionHasErrors('payment');
            $this->from($walletAdmin)->post($walletAdmin.'/pickup-review',['attempt_id'=>$attempt->id,'decision'=>'reject','reason'=>'No transaction'])->assertSessionHasErrors('payment');
            $this->post($walletAdmin.'/pickup-review',['attempt_id'=>$attempt->id,'decision'=>'reject','reason'=>'No transaction','no_funds'=>'1'])->assertRedirect($walletAdmin);
            $this->assertFalse($db->table('customer_order_holds')->where('acceptance_id',$walletAcceptance->id)->exists());
            $this->actingAs($b)->get($competitor)->assertSee('Choose payment method');
            $this->actingAs($a)->get($wallet)->assertSee('Reference rejected:');
            $second=['method'=>'kbzpay','merchant_key'=>hash('sha256',json_encode($accounts['kbzpay'])),'transaction_reference'=>'QA'.Str::random(20)];
            $this->post($wallet.'/pickup-payment',$second)->assertRedirect($wallet);
            $latest=$db->table('customer_order_wallet_attempts')->where('acceptance_id',$walletAcceptance->id)->latest('id')->first();
            $this->actingAs($admin)->from($cashAdmin)->post($cashAdmin.'/pickup-cash',['amount'=>'124999'])->assertSessionHasErrors('payment.received');
            $this->post($cashAdmin.'/pickup-cash',['amount'=>'130000'])->assertRedirect($cashAdmin);
            $this->post($cashAdmin.'/pickup-cash',['amount'=>'130000'])->assertRedirect($cashAdmin);
            $this->assertSame('sold',$items[6]->fresh()->status);
            $this->travel(23)->hours();
            $this->actingAs($b)->from($late)->post($late.'/pickup-payment',$second)->assertSessionHasErrors('payment');
            $this->actingAs($admin)->from($lateAdmin)->post($lateAdmin.'/pickup-cash',['amount'=>'125000'])->assertSessionHasErrors('payment');
            $this->post($walletAdmin.'/pickup-review',['attempt_id'=>$latest->id,'decision'=>'verify','amount'=>'250000'])->assertRedirect($walletAdmin);
            $this->post($walletAdmin.'/pickup-review',['attempt_id'=>$latest->id,'decision'=>'verify','amount'=>'250000'])->assertRedirect($walletAdmin);
            $pickup=$db->table('customer_order_pickups')->where('acceptance_id',$walletAcceptance->id)->sole();
            $this->assertNull($pickup->collected_at);
            $this->assertSame('stock_closed',$db->table('customer_order_requests')->find($competitorId)->status);
            $this->actingAs($b)->get($competitor)->assertSee('Pieces sold')->assertDontSee('Submit payment reference');
            $this->from($competitor)->post($competitor.'/pickup-payment',array_merge($second,['transaction_reference'=>'QA'.Str::random(20)]))->assertSessionHasErrors('payment');
            $this->actingAs($admin);
            $this->assertSame('sold',$items[4]->fresh()->status);$this->assertSame('sold',$items[5]->fresh()->status);
            $this->assertFalse($db->table('customer_order_holds')->where('acceptance_id',$walletAcceptance->id)->exists());
            $walletSale=$db->table('sales')->find($pickup->sale_id);
            $receiptPayload=app(\App\Services\SaleReceiptPayload::class)->fromSale($walletSale);
            $this->assertSame('pickup',$receiptPayload['fulfilment']);
            $this->assertSame('kbzpay',$receiptPayload['payment']['method']);
            $this->assertSame('250000',(string)$walletSale->total_mmk);
            $this->assertCount(2,$receiptPayload['items']);
            $this->actingAs($a)->get($wallet)->assertSee('Ready for pickup')->assertSee('Paid receipt')->assertDontSee('Amount due')->assertDontSee('Request cancellation');
            $this->actingAs($b)->get($wallet)->assertNotFound();
            $this->actingAs($admin)->post($walletAdmin.'/pickup-collect')->assertRedirect($walletAdmin);
            $this->post($walletAdmin.'/pickup-collect')->assertRedirect($walletAdmin);
            $this->assertNotNull($db->table('customer_order_pickups')->where('acceptance_id',$walletAcceptance->id)->sole()->collected_at);
            $this->assertSame(4,$db->table('sales')->where('cashier_id',$admin->id)->count());

            $this->actingAs($b)->get($late)->assertSee('Order closed.')->assertDontSee('Submit payment reference');
            $this->assertSame('payment_closed',$db->table('customer_order_requests')->find($lateId)->status);
            $this->actingAs($admin)->from($lateAdmin)->post($lateAdmin.'/reopen',['fulfilment'=>'pickup','reason'=>'Extend payment time','no_funds'=>'1','stock_safe'=>'1'])->assertSessionHasErrors('exception');
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[7]->id)->exists());
            $this->actingAs($b)->get($late)->assertSee('Payment expired')->assertDontSee('Amount due');

            // Paid orders cannot create cancellation requests, even by direct POST.
            $this->actingAs($a)->get($wallet)->assertDontSee('Request cancellation')->assertDontSee('Submit cancellation request');
            $this->from($wallet)->post($wallet.'/cancel-request',['reason'=>'Changed mind'])->assertSessionHasErrors('exception');
            $this->assertFalse($db->table('customer_order_cancellations')->where('order_id',$walletId)->exists());
            $this->get($cod)->assertDontSee('Request cancellation')->assertDontSee('Submit cancellation request');
            $this->from($cod)->post($cod.'/cancel-request',['reason'=>'Changed mind'])->assertSessionHasErrors('exception');
            $this->assertFalse($db->table('customer_order_cancellations')->where('order_id',$codId)->exists());
            // A legacy paid-order request must still be impossible to approve.
            $cancelId=$db->table('customer_order_cancellations')->insertGetId([
                'order_id'=>$walletId,'reason'=>'Legacy request','requested_at'=>now(),'status'=>'pending',
            ]);
            $approved=['decision'=>'approve','reason'=>'Reviewed','no_funds'=>'1','stock_safe'=>'1','cancellation_id'=>$cancelId];
            $this->actingAs($admin)->from($walletAdmin)->post($walletAdmin.'/cancel-decision',$approved)->assertSessionHasErrors('exception');
            $this->post($walletAdmin.'/cancel-decision',['decision'=>'reject','reason'=>'Paid order','cancellation_id'=>$cancelId])->assertRedirect($walletAdmin);
            $this->assertSame('sold',$items[4]->fresh()->status);
            $this->assertSame(4,$db->table('sales')->where('cashier_id',$admin->id)->count());

            $this->travelTo(CarbonImmutable::parse('2028-01-05 02:00:00','UTC'));
            [$revision,$revisionId]=$quote($a,[8,9]);
            $revisionAdmin=str_replace('/account/','/admin/',$revision);
            $original=$db->table('customer_order_quotes')->where('order_id',$revisionId)->sole();
            $items[9]->forceFill(['status'=>'unavailable'])->save();
            $requestRow=$db->table('customer_order_requests')->find($revisionId);
            $price=app(AdminOrderQuote::class)->prepare($requestRow);
            $this->actingAs($admin)->from($revisionAdmin)->post($revisionAdmin.'/quote',[
               'version'=>'1','pricing_key'=>$price['key'],'discount'=>'0','revision_reason'=>'Second piece unavailable',
               'lines'=>[['code'=>$items[8]->item_code,'wastage'=>'0','workmanship'=>'0']],
            ])->assertRedirect($revisionAdmin)->assertSessionHas('admin_order_quote_sent',true);
            $this->assertSame($original->snapshot,$db->table('customer_order_quotes')->find($original->id)->snapshot);
            $newQuote=$db->table('customer_order_quotes')->where('order_id',$revisionId)->where('version',2)->sole();
            $this->assertSame($items[9]->item_code,json_decode($newQuote->snapshot,true)['removed'][0]['code']);
            $this->actingAs($a)->get($revision)->assertSee('Removed from this quote')->assertSee('Second piece unavailable');
            $this->post($revision.'/accept',['version'=>1])->assertSessionHasErrors('accept_quote');
            $this->post($revision.'/accept',['version'=>2])->assertRedirect($revision);
            $this->post($revision.'/cancel-request',['reason'=>'No longer needed'])->assertRedirect($revision);
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[8]->id)->exists());
            $cancel=$db->table('customer_order_cancellations')->where('order_id',$revisionId)->sole();
            $this->actingAs($admin)->from($revisionAdmin)->post($revisionAdmin.'/cancel-decision',['cancellation_id'=>$cancel->id,'decision'=>'approve','reason'=>'Checked'])->assertSessionHasErrors('exception');
            $this->post($revisionAdmin.'/cancel-decision',['cancellation_id'=>$cancel->id,'decision'=>'approve','reason'=>'No funds and piece returned','no_funds'=>'1','stock_safe'=>'1'])->assertRedirect($revisionAdmin);
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[8]->id)->exists());
            $this->actingAs($a)->get($revision)->assertSee('Cancellation approved')->assertDontSee('Amount due');

            [$change,$changeId]=$quote($a,[10]);
            $changeAdmin=str_replace('/account/','/admin/',$change);
            $this->post($change.'/accept',['version'=>1])->assertRedirect($change);
            $oldAccept=$db->table('customer_order_acceptances')->where('order_id',$changeId)->sole();
            $this->actingAs($admin)->post($changeAdmin.'/reopen',['fulfilment'=>'cod','address'=>'QA local address','eligible'=>'1','reason'=>'Customer requested COD','no_funds'=>'1','stock_safe'=>'1'])->assertRedirect($changeAdmin);
            $this->assertNotNull($db->table('customer_order_acceptances')->find($oldAccept->id)->retired_at);
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[10]->id)->exists());
            $price=app(AdminOrderQuote::class)->prepare($db->table('customer_order_requests')->find($changeId));
            $this->post($changeAdmin.'/quote',['version'=>'1','pricing_key'=>$price['key'],'discount'=>'0','cod_confirmed'=>'1','lines'=>[['code'=>$items[10]->item_code,'wastage'=>'0','workmanship'=>'0']]])->assertRedirect($changeAdmin)->assertSessionHas('admin_order_quote_sent',true);
            $this->actingAs($a)->post($change.'/accept',['version'=>2])->assertRedirect($change);
            $newAccept=$db->table('customer_order_acceptances')->where('order_id',$changeId)->whereNull('retired_at')->sole();
            $this->assertNotSame($oldAccept->id,$newAccept->id);
            $this->actingAs($admin)->from($changeAdmin)->post($changeAdmin.'/dispatch',['acceptance_id'=>$oldAccept->id])->assertSessionHasErrors('exception');
            $this->post($changeAdmin.'/delivery-change',['acceptance_id'=>$newAccept->id,'kind'=>'address','address'=>'Updated QA local address','eligible'=>'1','reason'=>'Customer corrected address'])->assertRedirect($changeAdmin);
            $this->post($changeAdmin.'/dispatch',['acceptance_id'=>$newAccept->id])->assertRedirect($changeAdmin);
            $this->from($changeAdmin)->post($changeAdmin.'/delivery-change',['acceptance_id'=>$newAccept->id,'kind'=>'address','address'=>'Other QA address','eligible'=>'1','reason'=>'Late edit'])->assertSessionHasErrors('exception');
            $this->travel(24)->hours();
            $this->post($changeAdmin.'/delivery-change',['acceptance_id'=>$newAccept->id,'kind'=>'eta','eta'=>'2028-01-07T20:00','reason'=>'Shop delayed'])->assertRedirect($changeAdmin);
            $this->assertSame($newAccept->due_at,$db->table('customer_order_acceptances')->find($newAccept->id)->due_at);
            $this->actingAs($a)->get($change)->assertSee('Revised delivery estimate')->assertSee('Updated QA local address');
            $this->actingAs($admin)->from($changeAdmin)->post($changeAdmin.'/close',['acceptance_id'=>$newAccept->id,'kind'=>'delivery_failed','reason'=>'Cannot deliver','no_funds'=>'1'])->assertSessionHasErrors('exception');
            $this->post($changeAdmin.'/close',['acceptance_id'=>$newAccept->id,'kind'=>'delivery_failed','reason'=>'Returned safely','no_funds'=>'1','stock_safe'=>'1'])->assertRedirect($changeAdmin);
            $this->assertFalse($db->table('customer_order_holds')->where('inventory_item_id',$items[10]->id)->exists());
            $this->actingAs($a)->get($change)->assertSee('Delivery failed')->assertDontSee('Amount due');
            $this->assertSame(4,$db->table('sales')->where('cashier_id',$admin->id)->count());


        } finally {
            $db->rollBack();
            $this->travelBack();
        }
    }
}
