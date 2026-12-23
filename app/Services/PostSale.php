<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use Brick\Math\BigInteger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PostSale
{
    public function __construct(private ShopGoldRates $rates, private SalePayments $payments, private ShopReceiptProfile $profile) {}

    public function confirm(int $cashier, array $request): string
    {
        PickupOrderPolicy::expireDue();
        $hash = hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($cashier, $request, $hash): string {
            // Serialize the same cashier's retries even if their first response was lost.
            DB::table('users')->where('id', $cashier)->lockForUpdate()->first();
            $existing = DB::table('sales')->where('cashier_id', $cashier)->where('request_id', $request['request_id'])->first();
            if ($existing) {
                if (! hash_equals($existing->request_hash, $hash)) {
                    $this->conflict('request');
                }

                return $existing->receipt_code;
            }

            $shop = $this->profile->current();
            if ($shop === null) {
                $this->conflict('shop-profile');
            }

            $items = InventoryItem::query()->whereIn('item_code', array_column($request['items'], 'code'))
                ->orderBy('item_code')->lockForUpdate()->get()->keyBy('item_code');
            if ($items->count() !== count($request['items']) || $items->contains(fn ($item) => $item->status !== 'available')
                || OrderStockHold::ids($items->modelKeys(), true)) {
                $this->conflict('stock');
            }
            $ids = $items->pluck('purity_grade_id')->unique()->values()->all();
            $grades = PurityGrade::query()->whereIn('id', $ids)->where('is_active', true)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $resolved = $this->rates->saleRates($ids, lock: true);
            if ($resolved['date'] !== $request['rate_date']) {
                $this->conflict('rate');
            }

            $subtotal = BigInteger::zero();
            $lines = [];
            foreach ($request['items'] as $line) {
                $item = $items[$line['code']];
                $grade = $grades[$item->purity_grade_id] ?? null;
                if (! $grade || (int) $item->purity_grade_id !== (int) $line['grade']
                    || (int) $item->gross_weight_hundredths !== (int) $line['gross']) {
                    $this->conflict('stock');
                }

                $rate = $resolved['rates']->{$item->purity_grade_id} ?? null;
                if (! $rate || ! $rate['amount'] || (string) $rate['amount'] !== $line['rate'] || $rate['source'] !== $line['source']) {
                    $this->conflict('rate');
                }

                $composition = $this->composition($item, $line['composition'] ?? null);
                $goldWeight = $composition === [] ? (int) $item->gross_weight_hundredths : (int) $composition['net'];
                $gold = $this->value($goldWeight, $line['rate']);
                $wastage = $this->value((int) $line['wastage'], $line['rate']);
                $total = $gold->plus($composition['gemstoneValue'] ?? '0')->plus($wastage)->plus($line['workmanship']);
                $subtotal = $subtotal->plus($total);
                $snapshot = [
                    'code' => $item->item_code, 'name' => $item->name,
                    'grade' => $grade->only(['id', 'label_en', 'label_my']),
                    'gross' => $line['gross'], 'wastageWeight' => $line['wastage'],
                    'rate' => $line['rate'], 'source' => $line['source'], 'series' => $rate['series'] ?? null,
                    'gold' => (string) $gold, 'wastage' => (string) $wastage,
                    'workmanship' => $line['workmanship'], 'total' => (string) $total,
                ];
                $lines[] = ['inventory_item_id' => $item->id, 'snapshot' => json_encode($snapshot + $composition, JSON_THROW_ON_ERROR)];
            }

            $discount = BigInteger::of($request['discount']);
            if ($discount->isGreaterThan($subtotal)) {
                throw ValidationException::withMessages(['discount' => 'Discount cannot exceed the subtotal.']);
            }
            $due = $subtotal->minus($discount);
            if (! $due->isGreaterThan(BigInteger::zero())) {
                throw ValidationException::withMessages(['discount' => 'Discount must leave a positive amount due.']);
            }
            if ((string) $due !== $request['expected_total']) {
                $this->conflict('rate');
            }
            $payment = $this->payments->settle($request['payment'], $due);
            $now = now();
            if ($this->rates->today()->toDateString() !== $resolved['date']) {
                $this->conflict('rate');
            }
            $receipt = (string) Str::ulid();
            $sale = DB::table('sales')->insertGetId([
                'receipt_code' => $receipt, 'cashier_id' => $cashier,
                'request_id' => $request['request_id'], 'request_hash' => $hash,
                'rate_date' => $resolved['date'], 'sold_at' => $now,
                'shop_snapshot' => json_encode($shop, JSON_THROW_ON_ERROR),
                'customer_name' => $request['customer']['name'] ?? null,
                'customer_phone' => $request['customer']['phone'] ?? null,
                'subtotal_mmk' => (string) $subtotal, 'discount_mmk' => (string) $discount, 'total_mmk' => (string) $due,
            ]);
            DB::table('sale_pieces')->insert(array_map(fn ($line) => $line + ['sale_id' => $sale], $lines));
            DB::table('sale_payments')->insert($payment + ['sale_id' => $sale]);
            InventoryItem::query()->whereKey($items->modelKeys())->update(['status' => 'sold', 'updated_at' => $now]);

            PickupOrderPolicy::closeCompeting($items->modelKeys());
            return $receipt;
        }, 3);
    }

    private function composition(InventoryItem $item, ?array $reviewed): array
    {
        if ($item->piece_type === 'plain_gold' && $reviewed === null) {
            return [];
        }

        $net = (int) $item->net_gold_weight_hundredths;
        $rows = $item->gemstones ?? [];
        if ($item->piece_type !== 'stone_set' || $reviewed === null || $net <= 0
            || $net > (int) $item->gross_weight_hundredths || $net !== (int) ($reviewed['net'] ?? 0)
            || $rows === [] || count($rows) !== count($reviewed['gemstones'] ?? [])) {
            $this->conflict('stock');
        }

        $snapshot = [];
        $total = BigInteger::zero();
        foreach ($rows as $index => $row) {
            $expected = $reviewed['gemstones'][$index];
            if (!is_int($row['value'] ?? null) || $row['value'] < 0
                || $row['type'] !== $expected['type'] || $row['quantity'] !== (int) $expected['quantity']
                || $row['value'] !== (int) $expected['value']) {
                $this->conflict('stock');
            }
            $total = $total->plus($row['value']);
            $snapshot[] = ['type' => $row['type'], 'quantity' => $row['quantity'], 'value' => $row['value']];
        }

        return ['net' => (string) $net, 'gemstones' => $snapshot, 'gemstoneValue' => (string) $total];
    }

    private function value(int $hundredths, string $rate): BigInteger
    {
        return BigInteger::of($hundredths)->multipliedBy($rate)->plus(6400)->quotient(12800);
    }

    private function conflict(string $reason): never
    {
        throw new HttpResponseException(response()->json(['reason' => $reason], 409));
    }
}
