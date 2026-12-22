<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SaleVisibility
{
    public static function query(?User $actor): Builder
    {
        $query=DB::table('sales');
        if($actor?->internalRole()==='staff'){
            $query->where('cashier_id',$actor->id)
                ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('customer_order_cod_deliveries')->whereColumn('sale_id','sales.id'))
                ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('customer_order_pickups')->whereColumn('sale_id','sales.id'));
        }
        return $query;
    }
}
