<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pickup quote acceptance fixes the price, not stock. The first timely reference
 * claims every quoted piece atomically; a verified payment is still required. */
final class PickupOrderPolicy
{
    public static function quote(object $a): array
    {
        return json_decode(DB::table('customer_order_quotes')->where('id',$a->quote_id)->value('snapshot'),true,flags:JSON_THROW_ON_ERROR);
    }

    public static function lockedItems(array $quote)
    {
        return InventoryItem::query()->whereKey(array_column($quote['items'],'inventoryId'))
            ->with('purityGrade')->orderBy('item_code')->lockForUpdate()->get()->keyBy('id');
    }

    public static function stock(object $a,array $quote,$items,bool $lock=false): string
    {
        $ids=array_map('intval',array_column($quote['items'],'inventoryId'));
        if (!$ids || count($ids)!==count(array_unique($ids)) || $items->count()!==count($ids)) return 'unavailable';
        foreach($quote['items'] as $line){
            $item=$items[(int)$line['inventoryId']];
            if($item->status!=='available'||$item->item_code!==$line['code']) return 'unavailable';
            $weight=$item->piece_type==='stone_set'?$item->net_gold_weight_hundredths:$item->gross_weight_hundredths;
            $stones=$item->piece_type==='stone_set'?($item->gemstones??[]):[];
            if((int)$item->purity_grade_id!==(int)$line['purity']||(string)$weight!==$line['goldWeight']||$stones!=$line['composition']) return 'unavailable';
        }
        $holds=DB::table('customer_order_holds')->whereIn('inventory_item_id',$ids)->orderBy('inventory_item_id')
            ->when($lock,fn($q)=>$q->lockForUpdate())->get();
        if($holds->contains(fn($h)=>(int)$h->acceptance_id!==(int)$a->id)) return 'blocked';
        if($holds->isEmpty()) return 'available';
        return $holds->count()===count($ids)?'reserved':'unavailable';
    }

    public static function readStock(object $a): string
    {
        $quote=self::quote($a);
        $items=InventoryItem::query()->whereKey(array_column($quote['items'],'inventoryId'))->get()->keyBy('id');
        return self::stock($a,$quote,$items);
    }

    /** Caller must already hold the inventory rows and the order row. */
    public static function claim(object $a,array $quote,$items): void
    {
        $stock=self::stock($a,$quote,$items,true);
        if($stock==='reserved') return;
        if($stock!=='available') throw ValidationException::withMessages(['payment'=>'These pieces are no longer available for payment. Do not transfer money.']);
        DB::table('customer_order_holds')->insert(array_map(fn($id)=>['inventory_item_id'=>$id,'acceptance_id'=>$a->id],array_column($quote['items'],'inventoryId')));
    }

    /** Timely pending references and known payment issues must remain protected.
     * Expiry is also persisted on order/account access; scheduler is optional for background cleanup. */
    public static function expireDue(?int $customerId=null): int
    {
        $candidates=DB::table('customer_order_acceptances as a')->join('customer_order_requests as o','o.id','=','a.order_id')
            ->whereNull('a.retired_at')->where('o.status','accepted')->where('o.fulfilment','pickup')->where('a.due_at','<=',now())
            ->when($customerId!==null,fn($q)=>$q->where('o.customer_id',$customerId))
            ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('customer_order_pickups as p')->whereColumn('p.acceptance_id','a.id')->whereNotNull('p.sale_id'))
            ->select('a.*')->get();
        $closed=0;
        foreach($candidates as $candidate){
            $closed+=(int)DB::transaction(function()use($candidate){
                $quote=self::quote($candidate);
                self::lockedItems($quote);
                $o=DB::table('customer_order_requests')->where('id',$candidate->order_id)->lockForUpdate()->first();
                $a=OrderExceptions::acceptance($candidate->order_id,true);
                if(!$o||$o->status!=='accepted'||$o->fulfilment!=='pickup'||!$a||(int)$a->id!==(int)$candidate->id||\Carbon\CarbonImmutable::parse($a->due_at,'UTC')->isFuture()||self::protectedPayment($o,$a)) return false;
                self::close($o,$a,'payment_closed','The 24-hour payment window expired.');
                return true;
            },3);
        }
        return $closed;
    }

    private static function protectedPayment(object $o,object $a): bool
    {
        return DB::table('customer_order_pickups')->where('acceptance_id',$a->id)->whereNotNull('sale_id')->lockForUpdate()->first()!==null||OrderExceptions::paymentIssue($o->id,true)!==null||
            in_array(DB::table('customer_order_wallet_attempts')->where('acceptance_id',$a->id)->latest('id')->lockForUpdate()->first()?->status,['pending','unresolved'],true);
    }

    /** Called inside each successful sale transaction, after locking/selling its inventory. */
    public static function closeCompeting(array $soldIds,?int $winningOrder=null): void
    {
        if(!$soldIds) return;
        $orders=DB::table('customer_order_requests as o')->join('customer_order_acceptances as a','a.order_id','=','o.id')
            ->join('customer_order_quotes as q','q.id','=','a.quote_id')->whereNull('a.retired_at')
            ->where('o.status','accepted')->where('o.fulfilment','pickup')
            ->when($winningOrder!==null,fn($q)=>$q->where('o.id','!=',$winningOrder))
            ->where(function($q)use($soldIds){foreach($soldIds as $id)$q->orWhereJsonContains('q.snapshot->items',['inventoryId'=>(int)$id]);})
            ->orderBy('o.id')->select('o.*')->lockForUpdate()->get();
        foreach($orders as $o){
            $a=OrderExceptions::acceptance($o->id,true);
            if(!$a||self::protectedPayment($o,$a)) continue;
            self::close($o,$a,'stock_closed','One or more quoted pieces have been sold.');
        }
    }

    private static function close(object $o,object $a,string $status,string $reason): void
    {
        DB::table('customer_order_holds')->where('acceptance_id',$a->id)->delete();
        DB::table('customer_order_acceptances')->where('id',$a->id)->update(['retired_at'=>now()]);
        DB::table('customer_order_requests')->where('id',$o->id)->update(['status'=>$status,'updated_at'=>now()]);
        DB::table('customer_order_cancellations')->where('order_id',$o->id)->where('status','pending')->update(['status'=>'approved','reviewed_at'=>now(),'decision_reason'=>$reason]);
        RecordCustomerNotification::dispatch((int)$o->customer_id,($status==='payment_closed'?CustomerInbox::PICKUP_EXPIRED:CustomerInbox::PICKUP_SOLD),$o->reference,(int)$a->id)->afterCommit();
    }
}
