<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class OrderStockHold
{
    /** For mutations, call only after locking the matching inventory rows. */
    public static function ids(array $items, bool $lock = false): array
    {
        if ($items === []) {
            return [];
        }

        return DB::table('customer_order_holds')->whereIn('inventory_item_id', $items)
            ->orderBy('inventory_item_id')->when($lock, fn ($query) => $query->lockForUpdate())
            ->pluck('inventory_item_id')->map(fn ($id) => (int) $id)->all();
    }
}
