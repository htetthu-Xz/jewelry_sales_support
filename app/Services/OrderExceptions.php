<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use App\Models\InventoryItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderExceptions
{
    public static function cancellation(int $orderId): ?object
    {
        return DB::table('customer_order_cancellations')->where('order_id',$orderId)->latest('id')->first();
    }

    public static function events(int $orderId): array
    {
        return DB::table('customer_order_events')->where('order_id',$orderId)->orderByDesc('id')->limit(20)->get()->map(function ($event) {
            $event->details = $event->details ? json_decode($event->details,true,flags:JSON_THROW_ON_ERROR) : [];
            return $event;
        })->all();
    }

    private function order(string $reference, ?User $owner = null, bool $lock = false): object
    {
        $order = DB::table('customer_order_requests')->where('reference',$reference)
            ->when($owner,fn($q)=>$q->where('customer_id',$owner->id))
            ->when($lock,fn($q)=>$q->lockForUpdate())->first();
        abort_unless($order,404);
        return $order;
    }

    public static function acceptance(int $orderId,bool $lock=false): ?object
    {
        return DB::table('customer_order_acceptances')->where('order_id',$orderId)->whereNull('retired_at')->when($lock,fn($q)=>$q->lockForUpdate())->first();
    }

    private function lockOrderAndStock(string $reference): array
    {
        $before=$this->order($reference);
        $a=self::acceptance($before->id);
        $ids=$a? DB::table('customer_order_holds')->where('acceptance_id',$a->id)->pluck('inventory_item_id')->all():[];
        $codes = array_column(json_decode($before->pieces,true,flags:JSON_THROW_ON_ERROR),'code');
        InventoryItem::query()->where(function($q) use($ids,$codes){$q->whereIn('id',$ids)->orWhereIn('item_code',$codes);})->orderBy('item_code')->lockForUpdate()->get();
        $order=$this->order($reference,lock:true);
        $current=self::acceptance($order->id,true);
        if ($a?->id !== $current?->id || $order->status !== $before->status || $before->pieces !== $order->pieces) {
            $this->reject('The order changed. Refresh before continuing.');
        }
        return [$order,$current];
    }

    public static function requireCurrent(object $acceptance, ?int $submitted): void
    {
        if (($submitted !== null && (int)$acceptance->id !== $submitted)
            || ($submitted === null && DB::table('customer_order_acceptances')->where('order_id',$acceptance->order_id)->whereNotNull('retired_at')->exists())) {
            throw ValidationException::withMessages(['exception'=>'The acceptance changed. Refresh the order before continuing.']);
        }
    }

    public static function allUnavailable(object $order): bool
    {
        $codes=array_column(json_decode($order->pieces,true,flags:JSON_THROW_ON_ERROR),'code');
        $available=InventoryItem::query()->whereIn('item_code',$codes)->where('status','available')->get();
        $held=OrderStockHold::ids($available->modelKeys());
        return $available->every(fn($item)=>in_array((int)$item->id,$held,true));
    }

    public static function paid(?object $acceptance): bool
    {
        return $acceptance && (DB::table('customer_order_cod_deliveries')->where('acceptance_id',$acceptance->id)->whereNotNull('sale_id')->exists()
            || DB::table('customer_order_pickups')->where('acceptance_id',$acceptance->id)->whereNotNull('sale_id')->exists());
    }

    public static function paymentIssue(int $orderId,bool $lock=false): ?object
    {
        $event=DB::table('customer_order_events')->where('order_id',$orderId)->whereIn('kind',['payment_issue','payment_reconciled'])->latest('id')->when($lock,fn($q)=>$q->lockForUpdate())->first();
        return $event?->kind==='payment_issue' ? $event : null;
    }

    public function paymentIssueUpdate(User $admin,string $reference,array $input): void
    {
        DB::transaction(function () use ($admin,$reference,$input) {
            [$order,$a]=$this->lockOrderAndStock($reference);
            if ($order->status!=='accepted'||$order->fulfilment!=='pickup'||!$a||self::paid($a)) $this->reject('No unpaid pickup order to reconcile.');
            self::requireCurrent($a,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            $open=self::paymentIssue($order->id,true);
            if ($input['decision']==='resolve') {
                if (!$open || empty($input['no_funds'])) $this->reject('Confirm no outstanding funds or unresolved transfer before resolving.');
                $this->event($admin,$order,'payment_reconciled',$input['reason'],['acceptance'=>$a->id]);
                if (!in_array(DB::table('customer_order_wallet_attempts')->where('acceptance_id',$a->id)->latest('id')->value('status'),['pending','unresolved'],true)) DB::table('customer_order_holds')->where('acceptance_id',$a->id)->delete();
            } else {
                if ($open) $this->reject('An unresolved payment issue is already recorded.');
                if (!CarbonImmutable::parse($a->due_at,'UTC')->isFuture() && !in_array(DB::table('customer_order_wallet_attempts')->where('acceptance_id',$a->id)->latest('id')->lockForUpdate()->first()?->status,['pending','unresolved'],true)) $this->reject('The payment window expired; the order cannot be reopened.');
                $quote=PickupOrderPolicy::quote($a);
                PickupOrderPolicy::claim($a,$quote,PickupOrderPolicy::lockedItems($quote));
                $this->event($admin,$order,'payment_issue',$input['reason'],['acceptance'=>$a->id]);
            }
        },3);
    }

    private function safeRelease(object $order, ?object $a, array $input): void
    {
        if (self::paymentIssue($order->id)) $this->reject('Resolve the recorded payment issue before releasing stock.');
        if (self::paid($a)) $this->reject('Paid orders cannot be cancelled, closed or revised.');
        if (! $a) return;
        $attempt=DB::table('customer_order_wallet_attempts')->where('acceptance_id',$a->id)->latest('id')->first();
        if (in_array($attempt?->status,['pending','unresolved'],true)) $this->reject('Resolve the payment review before releasing stock.');
        if (empty($input['no_funds']) || empty($input['stock_safe'])) $this->reject('Confirm no funds are held and all pieces are safe at the shop.');
        $quote = app(CompleteCodDelivery::class)->quote($a);
        $expected = array_map('intval', array_column($quote['items'],'inventoryId'));
        sort($expected,SORT_NUMERIC);
        $holds = DB::table('customer_order_holds')->where('acceptance_id',$a->id)->orderBy('inventory_item_id')->lockForUpdate()->pluck('inventory_item_id')->map(fn($id)=>(int)$id)->all();
        if (($holds !== $expected && !($order->fulfilment==='pickup' && !$holds)) || ($holds && InventoryItem::query()->whereKey($expected)->where('status','available')->count() !== count($expected))) {
            $this->reject('Reserved stock does not match the accepted order. Resolve the inventory discrepancy before release.');
        }
        DB::table('customer_order_holds')->where('acceptance_id',$a->id)->delete();
        DB::table('customer_order_acceptances')->where('id',$a->id)->update(['retired_at'=>now()]);
    }

    public function requestCancel(User $customer,string $reference,string $reason): void
    {
        PickupOrderPolicy::expireDue((int)$customer->id);
        DB::transaction(function () use ($customer,$reference,$reason) {
            $order=$this->order($reference,$customer,true);
            if (! in_array($order->status,['requested','quoted','accepted'],true)) $this->reject('This order is closed.');
            if (self::paid(self::acceptance($order->id))) $this->reject('Paid orders cannot be cancelled.');
            if (self::cancellation($order->id)?->status==='pending') $this->reject('A cancellation request is already under review.');
            DB::table('customer_order_cancellations')->insert(['order_id'=>$order->id,'reason'=>$reason,'requested_at'=>now(),'status'=>'pending']);
        },3);
    }

    public function decideCancel(User $admin,string $reference,array $input): void
    {
        DB::transaction(function () use ($admin,$reference,$input) {
            [$order,$a]=$this->lockOrderAndStock($reference);
            $cancel=self::cancellation($order->id);
            if (! $cancel || $cancel->status!=='pending' || (int)$cancel->id !== (int)$input['cancellation_id']) $this->reject('The cancellation request is no longer pending.');
            if ($input['decision']==='approve') {
                if (! in_array($order->status,['requested','quoted','accepted'],true)) $this->reject('This order is already closed.');
                $this->safeRelease($order,$a,$input);
                DB::table('customer_order_requests')->where('id',$order->id)->update(['status'=>'cancelled','updated_at'=>now()]);
            }
            DB::table('customer_order_cancellations')->where('id',$cancel->id)->update([
                'status'=>$input['decision']==='approve'?'approved':'rejected','reviewed_by'=>$admin->id,'reviewed_at'=>now(),'decision_reason'=>$input['reason'],
            ]);
            $this->event($admin,$order,'cancellation_'.$input['decision'],$input['reason'],['acceptance'=>$a?->id,'noFunds'=>!empty($input['no_funds']),'stockSafe'=>!empty($input['stock_safe'])]);
        },3);
    }

    // Called from the same order-locked transaction that posts a sale.
    public static function rejectPendingAfterPayment(User $admin,object $order): void
    {
        DB::table('customer_order_cancellations')->where('order_id',$order->id)->where('status','pending')->update([
            'status'=>'rejected','reviewed_by'=>$admin->id,'reviewed_at'=>now(),'decision_reason'=>'Full payment was confirmed; a paid order cannot be cancelled.',
        ]);
    }

    public function close(User $admin,string $reference,array $input): void
    {
        DB::transaction(function () use ($admin,$reference,$input) {
            [$order,$a]=$this->lockOrderAndStock($reference);
            if($a) self::requireCurrent($a,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            $kind=$input['kind'];
            if ($kind==='unavailable') {
                if (!in_array($order->status,['requested','quoted'],true)) $this->reject('Only a request without an active acceptance can be closed as unavailable.');
                if (!self::allUnavailable($order)) $this->reject('Available pieces remain. Send a revised quote or review a cancellation instead.');
                $status='closed';
            } elseif ($kind==='payment_expired') {
                if ($order->status!=='accepted' || $order->fulfilment!=='pickup' || !$a || CarbonImmutable::parse($a->due_at,'UTC')->isFuture()) $this->reject('This pickup payment is not expired.');
                $status='payment_closed';
            } else {
                if ($order->status!=='accepted' || $order->fulfilment!=='cod' || !$a) $this->reject('No active COD order to close.');
                $status='delivery_failed';
            }
            $this->safeRelease($order,$a,$input);
            DB::table('customer_order_requests')->where('id',$order->id)->update(['status'=>$status,'updated_at'=>now()]);
            DB::table('customer_order_cancellations')->where('order_id',$order->id)->where('status','pending')->update(['status'=>'approved','reviewed_by'=>$admin->id,'reviewed_at'=>now(),'decision_reason'=>$input['reason']]);
            $this->event($admin,$order,$status,$input['reason'],['acceptance'=>$a?->id,'noFunds'=>!empty($input['no_funds']),'stockSafe'=>!empty($input['stock_safe'])]);
        },3);
    }

    public function delivery(User $admin,string $reference,array $input): void
    {
        DB::transaction(function () use ($admin,$reference,$input) {
            $order=$this->order($reference,lock:true);
            $a=self::acceptance($order->id);
            if ($order->status!=='accepted'||$order->fulfilment!=='cod'||!$a||self::paid($a)) $this->reject('No active unpaid delivery.');
            self::requireCurrent($a,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            $dispatched=DB::table('customer_order_cod_deliveries')->where('acceptance_id',$a->id)->exists();
            if ($input['kind']==='address') {
                if ($dispatched||empty($input['eligible'])||blank($input['address']??null)) $this->reject('Only a verified local address can be changed before dispatch.');
                $old=$order->delivery_address;
                DB::table('customer_order_requests')->where('id',$order->id)->update(['delivery_address'=>$input['address'],'updated_at'=>now()]);
                $this->event($admin,$order,'delivery_address',$input['reason'],['previous'=>$old,'address'=>$input['address']]);
            } else {
                $eta=CarbonImmutable::parse($input['eta'],'Asia/Yangon')->utc();
                if(!$eta->isFuture()) $this->reject('Enter a future delivery estimate.');
                $this->event($admin,$order,'delivery_eta',$input['reason'],['eta'=>$eta->toIso8601String(),'originalDue'=>$a->due_at]);
            }
        },3);
    }

    public function reopen(User $admin,string $reference,array $input): void
    {
        DB::transaction(function () use ($admin,$reference,$input) {
            [$order,$a]=$this->lockOrderAndStock($reference);
            if ($order->status!=='accepted'||!$a) $this->reject('No accepted quote to revise.');
            self::requireCurrent($a,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            if ($order->fulfilment==='pickup' && !CarbonImmutable::parse($a->due_at,'UTC')->isFuture()) $this->reject('Expired pickup orders cannot be reopened.');
            if (DB::table('customer_order_cod_deliveries')->where('acceptance_id',$a->id)->exists()) $this->reject('Cannot revise a dispatched order.');
            if (self::paid(self::acceptance($order->id))) $this->reject('Paid orders cannot be cancelled.');
            if (self::cancellation($order->id)?->status==='pending') $this->reject('Review the cancellation request first.');
            $this->safeRelease($order,$a,$input);
            $method=$input['fulfilment'];
            if ($method==='cod' && (empty($input['eligible'])||blank($input['address']??null))) $this->reject('Confirm the eligible local delivery address.');
            DB::table('customer_order_requests')->where('id',$order->id)->update([
                'status'=>'requested','fulfilment'=>$method,'delivery_city'=>$method==='cod'?config('storefront.delivery_city'):null,
                'delivery_address'=>$method==='cod'?$input['address']:null,'updated_at'=>now(),
            ]);
            $this->event($admin,$order,'quote_reopen',$input['reason'],['acceptance'=>$a->id,'oldMethod'=>$order->fulfilment,'newMethod'=>$method]);
        },3);
    }

    public function event(User $actor,object $order,string $kind,string $reason,array $details=[]): void
    {
        $id=DB::table('customer_order_events')->insertGetId([
            'order_id'=>$order->id,'actor_id'=>$actor->id,'kind'=>$kind,'reason'=>$reason,
            'details'=>json_encode($details,JSON_THROW_ON_ERROR),'created_at'=>now(),
        ]);
        RecordCustomerNotification::dispatch((int)$order->customer_id,CustomerInbox::ORDER_EXCEPTION,$order->reference,$id)->afterCommit();
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['exception'=>$message]);
    }
}
