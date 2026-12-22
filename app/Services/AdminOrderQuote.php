<?php

namespace App\Services;

use App\Jobs\DeliverCustomerQuote;
use App\Models\InventoryItem;
use App\Models\User;
use Brick\Math\BigInteger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminOrderQuote
{
    public function __construct(private ShopGoldRates $rates) {}

    public static function latest(int $orderId, bool $lock = false): ?object
    {
        return DB::table('customer_order_quotes')->where('order_id', $orderId)->orderByDesc('version')->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    public static function latestExpiry(string $orderIdColumn): \Illuminate\Database\Query\Builder
    {
        return DB::table('customer_order_quotes')->select('expires_at')
            ->whereColumn('order_id', $orderIdColumn)->orderByDesc('version')->limit(1);
    }

    public static function active(?object $quote): bool
    {
        return $quote !== null && CarbonImmutable::parse($quote->expires_at, config('app.timezone'))->isFuture();
    }

    public function prepare(object $order, bool $lock = false): array
    {
        $requested = json_decode($order->pieces, true, flags: JSON_THROW_ON_ERROR);
        $items = InventoryItem::query()->whereIn('item_code', array_column($requested, 'code'))->orderBy('item_code')
            ->when($lock, fn ($query) => $query->lockForUpdate())->with('purityGrade')->get()->keyBy('item_code');
        $held = OrderStockHold::ids($items->modelKeys(), $lock);
        $resolved = $this->rates->saleRates($items->pluck('purity_grade_id')->unique()->values()->all(), $lock);
        $lines = [];
        foreach ($requested as $piece) {
            $item = $items->get($piece['code']);
            $rate = $item ? ($resolved['rates']->{$item->purity_grade_id} ?? null) : null;
            $weight = $item?->piece_type === 'stone_set'
                ? (int) $item->net_gold_weight_hundredths : (int) $item?->gross_weight_hundredths;
            $stones = $item?->piece_type === 'stone_set' ? ($item->gemstones ?? []) : [];
            $known = $item?->piece_type === 'plain_gold' || ($item?->piece_type === 'stone_set' && $stones !== []
                && collect($stones)->every(fn ($stone) => is_int($stone['value'] ?? null) && $stone['value'] >= 0));
            $available = $item?->status === 'available' && !in_array((int) $item->id, $held, true);
            $error = match (true) {
                ! $available => 'stock',
                ! $known || $weight < 1 || $weight > (int) $item->gross_weight_hundredths => 'composition',
                empty($rate['amount']) => 'rate',
                default => null,
            };
            $lines[] = $piece + [
                'inventoryId' => $item?->id, 'purity' => $item?->purity_grade_id,
                'defaultWastage' => $item?->default_wastage_hundredths,
                'defaultWorkmanship' => $item?->default_workmanship_mmk,
                'grossWeight' => $item ? (string) $item->gross_weight_hundredths : null,
                'gradeSnapshot' => $item?->purityGrade?->only(['id', 'label_en', 'label_my']),
                'goldWeight' => (string) $weight, 'available' => $available, 'error' => $error,
                'rate' => isset($rate['amount']) ? (string) $rate['amount'] : null,
                'rateSource' => $rate['source'] ?? null, 'rateSeries' => $rate['series'] ?? null,
                'gold' => $error === null ? (string) self::value($weight, (string) $rate['amount']) : null,
                'gemstone' => $known ? (string) collect($stones)->reduce(fn ($total, $stone) => $total->plus($stone['value']), BigInteger::zero()) : null,
                'composition' => $stones,
            ];
        }

        return ['date' => $resolved['date'], 'lines' => $lines,
            'key' => hash('sha256', json_encode([$resolved['date'], $lines], JSON_THROW_ON_ERROR)),
            'ready' => $lines !== [] && !collect($lines)->contains(fn ($line) => $line['error'] !== null)];
    }

    public function issue(string $reference, User $admin, array $input): object
    {
        return DB::transaction(function () use ($reference, $admin, $input): object {
            $query = DB::table('customer_order_requests')->where('reference', $reference);
            $before = (clone $query)->first();
            abort_unless($before, 404);

            // Follow inventory-before-order lock order, as customer submission does.
            $pricing = $this->prepare($before, true);
            $order = $query->lockForUpdate()->first();
            abort_unless($order, 404);
            $latest = self::latest((int) $order->id, true);
            $revisionReason = trim($input['revision_reason'] ?? '');
            $reopened = DB::table('customer_order_events')->where('order_id',$order->id)->where('kind','quote_reopen')->exists();
            $revision = $order->status === 'quoted' && self::active($latest) && $revisionReason !== '';
            if ((! $revision && ($order->status !== 'requested' || (self::active($latest) && ! $reopened)))
                || (int) ($latest?->version ?? 0) !== (int) $input['version']
                || OrderExceptions::cancellation($order->id)?->status === 'pending') {
                $this->reject('A customer request is required before sending a new quote. Refresh to review this order.');
            }
            if ($order->pieces !== $before->pieces || $pricing['key'] !== $input['pricing_key']
                || $pricing['date'] !== $this->rates->today()->toDateString()) {
                $this->reject('Stock, pricing or shop rates changed. Refresh the order before sending the quote.');
            }
            if ($order->fulfilment === 'cod' && (! $input['cod_confirmed']
                || $order->delivery_city !== config('storefront.delivery_city') || blank($order->delivery_address))) {
                $this->reject('Confirm that the delivery address is eligible for local COD.');
            }

            $customer = User::query()->find($order->customer_id);
            if (! $customer || $customer->is_admin || ! $customer->hasVerifiedEmail()) {
                $this->reject('The customer needs a verified email before you can send a quote.');
            }

            $charges = collect($input['lines'])->keyBy('code');
            $selected = collect($pricing['lines'])->filter(fn($line) => $charges->has($line['code']))->values();
            $removed = collect($pricing['lines'])->reject(fn($line) => $charges->has($line['code']))->map(fn($line)=>['code'=>$line['code'],'name'=>$line['name']])->values()->all();
            if ($selected->isEmpty() || $selected->count() !== $charges->count() || $selected->contains(fn($line)=>$line['error'] !== null)) {
                $this->reject('Choose available pieces with complete pricing.');
            }
            if ($removed && $revisionReason === '') {
                $this->reject('Explain the removed pieces before sending a revised quote.');
            }
            $subtotal = BigInteger::zero();
            $lines = [];
            foreach ($selected as $line) {
                $entry = $charges[$line['code']];
                $wastage = self::value((int) $entry['wastage'], $line['rate']);
                $total = BigInteger::of($line['gold'])->plus($line['gemstone'])->plus($wastage)->plus($entry['workmanship']);
                $subtotal = $subtotal->plus($total);
                $lines[] = $line + ['wastageWeight' => (int) $entry['wastage'], 'wastage' => (string) $wastage,
                    'workmanship' => (string) $entry['workmanship'], 'total' => (string) $total];
            }
            $discount = BigInteger::of($input['discount']);
            if ($discount->isGreaterThanOrEqualTo($subtotal)) {
                $this->reject('The quote total must be greater than zero.');
            }

            $now = now();
            $quoteId = DB::table('customer_order_quotes')->insertGetId([
                'order_id' => $order->id, 'issued_by' => $admin->id, 'version' => (int) ($latest?->version ?? 0) + 1,
                'issued_at' => $now, 'expires_at' => $now->copy()->addHours(3),
                'snapshot' => json_encode([
                    'items' => $lines, 'removed' => $removed, 'revisionReason' => $revisionReason, 'rateDate' => $pricing['date'], 'fulfilment' => $order->fulfilment,
                    'deliveryCity' => $order->delivery_city, 'deliveryAddress' => $order->delivery_address,
                    'subtotal' => (string) $subtotal, 'discount' => (string) $discount, 'total' => (string) $subtotal->minus($discount),
                ], JSON_THROW_ON_ERROR),
            ]);
            $patch = ['status' => 'quoted', 'updated_at' => $now];
            if ($removed) {
                $codes = $selected->pluck('code')->all();
                $patch['pieces'] = json_encode(array_values(array_filter(json_decode($order->pieces,true,flags:JSON_THROW_ON_ERROR),fn($piece)=>in_array($piece['code'],$codes,true))),JSON_THROW_ON_ERROR);
            }
            DB::table('customer_order_requests')->where('id', $order->id)->update($patch);
            if ($revisionReason !== '') {
                app(OrderExceptions::class)->event($admin,$order,'quote_revision',$revisionReason,['quoteId'=>$quoteId,'removed'=>$removed]);
            }

            // Keep the new quote and its delivery job atomic on the local database queue.
            if ((config('queue.connections.database.connection') ?: config('database.default')) !== DB::connection()->getName()) {
                $this->reject('The quote queue must use the same database as the orders.');
            }
            Bus::dispatch((new \App\Jobs\RecordCustomerNotification($customer->id, CustomerInbox::QUOTE_READY, $order->reference, $quoteId))->onConnection('database'));
            Bus::dispatch(new DeliverCustomerQuote($quoteId));

            return $order;
        }, 3);
    }

    private static function value(int $weight, string $rate): BigInteger
    {
        // Same hundredths-of-yway unit and half-up rule as counter checkout.
        return BigInteger::of($weight)->multipliedBy($rate)->plus(6400)->quotient(12800);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['quote' => $message]);
    }
}
