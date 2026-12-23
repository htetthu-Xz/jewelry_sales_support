<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PostAcceptedOrderSale
{
    // Caller must own inventory and order locks, and validate payment.
    public function post(User $admin, object $order, object $acceptance, array $quote, $items, array $ids, array $payment, string $channel): int
    {
        $holds = DB::table('customer_order_holds')->where('acceptance_id', $acceptance->id)
                ->orderBy('inventory_item_id')->lockForUpdate()->pluck('inventory_item_id')->map(fn ($id) => (int) $id)->all();
        $expected = $ids;
        sort($expected, SORT_NUMERIC);
        if ($expected === [] || $holds !== $expected || $items->count() !== count($ids)
                || $items->contains(fn ($item) => $item->status !== 'available')) {
                $this->reject('Reserved stock does not match this order. No sale was recorded.');
        }

        $lines = [];
        foreach ($quote['items'] as $line) {
                $item = $items[(int) $line['inventoryId']];
                $grade = $line['gradeSnapshot'] ?? $item->purityGrade?->only(['id', 'label_en', 'label_my']);
                if (! $grade || $item->item_code !== $line['code'] || (int) $item->purity_grade_id !== (int) $line['purity']) {
                    $this->reject('A reserved piece no longer matches its quote. No sale was recorded.');
                }
                $snapshot = [
                    'code' => $line['code'], 'name' => $line['name'], 'grade' => $grade,
                    'gross' => $line['grossWeight'] ?? (string) $item->gross_weight_hundredths,
                    'wastageWeight' => $line['wastageWeight'], 'rate' => $line['rate'],
                    'source' => $line['rateSource'], 'series' => $line['rateSeries'] ?? null,
                    'gold' => $line['gold'], 'wastage' => $line['wastage'],
                    'workmanship' => $line['workmanship'], 'total' => $line['total'],
                ];
                if ($line['composition'] !== []) {
                    $snapshot += [
                        'net' => $line['goldWeight'], 'gemstones' => $line['composition'], 'gemstoneValue' => $line['gemstone'],
                    ];
                }
                $lines[] = ['inventory_item_id' => $item->id, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)];
        }


        $now = now();
        $saleId = DB::table('sales')->insertGetId([
                'receipt_code' => (string) Str::ulid(), 'cashier_id' => $admin->id, 'request_id' => (string) Str::uuid(),
                'request_hash' => hash('sha256', $channel.':'.$order->reference), 'rate_date' => $quote['rateDate'], 'sold_at' => $now,
                'shop_snapshot' => $acceptance->shop_snapshot,
                'customer_name' => DB::table('users')->where('id', $order->customer_id)->value('name'),
                'customer_phone' => SaleCustomerDetails::phoneDigits($order->contact_phone),
                'subtotal_mmk' => $quote['subtotal'], 'discount_mmk' => $quote['discount'], 'total_mmk' => $quote['total'],
        ]);
        DB::table('sale_pieces')->insert(array_map(fn ($line) => $line + ['sale_id' => $saleId], $lines));
        DB::table('sale_payments')->insert($payment + ['sale_id' => $saleId]);
        InventoryItem::query()->whereKey($ids)->update(['status' => 'sold', 'updated_at' => $now]);
        DB::table('customer_order_holds')->where('acceptance_id', $acceptance->id)->delete();

        PickupOrderPolicy::closeCompeting($ids,(int)$order->id);
        OrderExceptions::rejectPendingAfterPayment($admin,$order);
        return $saleId;
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}