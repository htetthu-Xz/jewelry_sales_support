<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use LogicException;

final class QuoteExpiryNotifications
{
    /**
     * Queue one notice per latest expired quote. Do not reopen the order,
     * issue a replacement quote, reserve stock, or create any payment.
     */
    public function queueDue(?int $customerId = null): int
    {
        if ((config('queue.connections.database.connection') ?: config('database.default')) !== DB::connection()->getName()) {
            throw new LogicException('Quote expiry notifications require the same database queue as orders.');
        }

        $queued = 0;
        DB::table('customer_order_quotes as q')
            ->join('customer_order_requests as o', 'o.id', '=', 'q.order_id')
            ->where('o.status', 'quoted')
            ->whereNull('q.expiry_notification_queued_at')
            ->where('q.expires_at', '<=', now())
            ->when($customerId !== null, fn ($query) => $query->where('o.customer_id', $customerId))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('customer_order_quotes as newer')
                ->whereColumn('newer.order_id', 'q.order_id')->whereColumn('newer.version', '>', 'q.version'))
            ->select(['q.id as quote_id', 'q.order_id'])
            ->chunkById(100, function ($candidates) use (&$queued): void {
                foreach ($candidates as $candidate) {
                    $queued += (int) DB::transaction(function () use ($candidate): bool {
                        // Match quote issuance/acceptance: order first, then latest quote.
                        $order = DB::table('customer_order_requests')->where('id', $candidate->order_id)->lockForUpdate()->first();
                        if (! $order || $order->status !== 'quoted') {
                            return false;
                        }

                        $quote = AdminOrderQuote::latest((int) $order->id, true);
                        if (! $quote || (int) $quote->id !== (int) $candidate->quote_id
                            || $quote->expiry_notification_queued_at !== null || AdminOrderQuote::active($quote)) {
                            return false;
                        }

                        // The marker and durable queue entry commit together, even with the worker offline.
                        Bus::dispatch((new RecordCustomerNotification(
                            (int) $order->customer_id, CustomerInbox::QUOTE_EXPIRED, $order->reference, (int) $quote->id
                        ))->onConnection('database')->beforeCommit());
                        DB::table('customer_order_quotes')->where('id', $quote->id)
                            ->update(['expiry_notification_queued_at' => now()]);

                        return true;
                    }, 3);
                }
            }, 'q.id', 'quote_id');

        return $queued;
    }
}
