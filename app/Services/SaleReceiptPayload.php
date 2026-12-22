<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class SaleReceiptPayload
{
    // Access to the sale must be checked by the calling controller.
    public function fromSale(?object $sale): array
    {
        abort_unless($sale, 404);
        $cod = DB::table('customer_order_cod_deliveries')->where('sale_id', $sale->id)->exists();
        $pickup = DB::table('customer_order_pickups')->where('sale_id', $sale->id)->exists();
        $payment = DB::table('sale_payments')->where('sale_id', $sale->id)->first();
        abort_unless($payment, 404);
        $lines = DB::table('sale_pieces')->where('sale_id', $sale->id)->orderBy('id')->pluck('snapshot')
            ->map(fn ($value) => json_decode($value, true, flags: JSON_THROW_ON_ERROR))->all();

        return [
            'code' => $sale->receipt_code,
            'soldAt' => CarbonImmutable::parse($sale->sold_at, 'UTC')->toIso8601String(),
            'rateDate' => $sale->rate_date,
            'shop' => $sale->shop_snapshot === null ? null : json_decode($sale->shop_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'subtotal' => $sale->subtotal_mmk, 'discount' => $sale->discount_mmk, 'total' => $sale->total_mmk,
            'items' => $lines, 'channel' => ($cod || $pickup) ? 'online' : 'in_store', 'fulfilment' => $cod ? 'delivery' : ($pickup ? 'pickup' : 'counter'),
            'payment' => ['method' => $payment->method, ...json_decode($payment->details, true, flags: JSON_THROW_ON_ERROR)],
        ];
    }
}
