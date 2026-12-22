<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use App\Models\InventoryItem;
use App\Models\User;
use Brick\Math\BigInteger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CompleteCodDelivery
{
    public function __construct(private PostAcceptedOrderSale $poster) {}

    public function dispatch(User $admin, string $reference, ?int $acceptanceId = null): bool
    {
        return DB::transaction(function () use ($admin, $reference, $acceptanceId): bool {
            [$order, $acceptance] = $this->accepted($reference, lock: true);
            OrderExceptions::requireCurrent($acceptance,$acceptanceId);
            if (DB::table('customer_order_cod_deliveries')->where('acceptance_id', $acceptance->id)->exists()) {
                return false;
            }

            DB::table('customer_order_cod_deliveries')->insert([
                'acceptance_id' => $acceptance->id, 'dispatched_by' => $admin->id, 'dispatched_at' => now(),
            ]);
            $this->notify($order, CustomerInbox::COD_DISPATCHED);

            return true;
        }, 3);
    }

    public function settle(User $admin, string $reference, string $confirmedAmount, ?int $acceptanceId = null): bool
    {
        return DB::transaction(function () use ($admin, $reference, $confirmedAmount, $acceptanceId): bool {
            [, $before] = $this->accepted($reference);
            $quote = $this->quote($before);
            $ids = array_map('intval', array_column($quote['items'], 'inventoryId'));
            // Match the checkout and quote-acceptance lock order: inventory before order.
            $items = InventoryItem::query()->whereKey($ids)->with('purityGrade')->orderBy('item_code')->lockForUpdate()->get()->keyBy('id');
            [$order, $acceptance] = $this->accepted($reference, lock: true);
            OrderExceptions::requireCurrent($acceptance,$acceptanceId);
            $delivery = DB::table('customer_order_cod_deliveries')->where('acceptance_id', $acceptance->id)->lockForUpdate()->first();
            if (! $delivery || (int) $before->id !== (int) $acceptance->id) {
                $this->reject('Mark this order as dispatched before confirming delivery.');
            }
            if ($delivery->sale_id !== null) {
                return false;
            }
            if ($confirmedAmount !== (string) $quote['total']) {
                $this->reject('Confirm the full cash amount shown on the order.');
            }
            $payment = app(SalePayments::class)->settle(['method' => 'cash', 'received' => $confirmedAmount], BigInteger::of($quote['total']));
            $saleId = $this->poster->post($admin, $order, $acceptance, $quote, $items, $ids, $payment, 'cod');

            DB::table('customer_order_cod_deliveries')->where('acceptance_id', $acceptance->id)->update(['sale_id' => $saleId]);
            $this->notify($order, CustomerInbox::COD_DELIVERED);

            return true;
        }, 3);
    }

    public function accepted(string $reference, bool $lock = false): array
    {
        $order = DB::table('customer_order_requests')->where('reference', $reference)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($order && $order->fulfilment === 'cod', 404);
        $acceptance = DB::table('customer_order_acceptances')->where('order_id', $order->id)->whereNull('retired_at')->first();
        if ($order->status !== 'accepted' || ! $acceptance) {
            $this->reject('This order does not have an accepted COD quote.');
        }

        return [$order, $acceptance];
    }

    public function quote(object $acceptance): array
    {
        $value = DB::table('customer_order_quotes')->where('order_id', $acceptance->order_id)->where('id', $acceptance->quote_id)->value('snapshot');
        abort_unless($value, 404);

        return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
    }

    private function notify(object $order, string $kind): void
    {
        RecordCustomerNotification::dispatch((int) $order->customer_id, $kind, $order->reference)->afterCommit();
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['cod' => $message])->redirectTo(route('admin.orders.show', request()->route('reference')));
    }
}
