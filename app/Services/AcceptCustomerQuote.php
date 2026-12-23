<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AcceptCustomerQuote
{
    public function __construct(private ShopReceiptProfile $profiles) {}

    public function accept(User $customer, string $reference, int $version): bool
    {
        PickupOrderPolicy::expireDue();
        return DB::transaction(function () use ($customer, $reference, $version): bool {
            $query = DB::table('customer_order_requests')->where('customer_id', $customer->id)->where('reference', $reference);
            $initial = (clone $query)->first();
            abort_unless($initial, 404);
            if (! $customer->hasVerifiedEmail()) {
                $this->reject('verify');
            }

            $candidate = DB::table('customer_order_quotes')->where('order_id', $initial->id)->where('version', $version)->first();
            if (! $candidate) {
                $this->reject('changed');
            }
            $quote = json_decode($candidate->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $lines = $quote['items'];
            $ids = array_map('intval', array_column($lines, 'inventoryId'));

            // Same item-code lock order as counter checkout, before taking an order lock.
            $items = InventoryItem::query()->whereKey($ids)->orderBy('item_code')->lockForUpdate()->get()->keyBy('id');
            $order = $query->lockForUpdate()->first();
            abort_unless($order, 404);
            $accepted = DB::table('customer_order_acceptances')->where('order_id', $order->id)->whereNull('retired_at')->lockForUpdate()->first();
            if ($accepted && (int) $accepted->quote_id === (int) $candidate->id) {
                return false;
            }
            $latest = AdminOrderQuote::latest((int) $order->id, true);
            if ($accepted || OrderExceptions::cancellation($order->id)?->status === 'pending' || $order->status !== 'quoted' || (int) $latest?->id !== (int) $candidate->id) {
                $this->reject('changed');
            }

            $now = CarbonImmutable::now('UTC');
            if ($now->greaterThanOrEqualTo(CarbonImmutable::parse($latest->expires_at, config('app.timezone')))) {
                $this->reject('expired');
            }

            if ($ids === [] || count(array_unique($ids)) !== count($lines) || $items->count() !== count($lines)
                || OrderStockHold::ids($ids, true)) {
                $this->reject('stock');
            }

            foreach ($lines as $line) {
                $item = $items[(int) $line['inventoryId']];
                if ($item->status !== 'available' || $item->item_code !== $line['code']) {
                    $this->reject('stock');
                }
                $weight = $item->piece_type === 'stone_set' ? $item->net_gold_weight_hundredths : $item->gross_weight_hundredths;
                $stones = $item->piece_type === 'stone_set' ? ($item->gemstones ?? []) : [];
                if ((int) $item->purity_grade_id !== (int) $line['purity'] || (string) $weight !== $line['goldWeight']
                    || $stones != $line['composition']) {
                    $this->reject('changed');
                }
            }

            $acceptance = DB::table('customer_order_acceptances')->insertGetId([
                'order_id' => $order->id, 'quote_id' => $latest->id,
                'shop_snapshot' => json_encode($this->profiles->current() ?? ['name' => 'Shwe Nadi Gold & Jewellery'], JSON_THROW_ON_ERROR),
                'accepted_at' => $now, 'due_at' => $now->addHours(24),
            ]);
            if ($order->fulfilment === 'cod') {
                DB::table('customer_order_holds')->insert(array_map(fn ($id) => [
                    'inventory_item_id' => $id, 'acceptance_id' => $acceptance,
                ], $ids));
            }
            DB::table('customer_order_requests')->where('id', $order->id)->update(['status' => 'accepted', 'updated_at' => $now]);

            return true;
        }, 3);
    }

    private function reject(string $key): never
    {
        throw ValidationException::withMessages(['accept_quote' => $key])
            ->redirectTo(route('customer.orders.history.show', request()->route('reference')));
    }
}
