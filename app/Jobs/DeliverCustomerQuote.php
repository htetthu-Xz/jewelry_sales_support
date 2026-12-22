<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AdminOrderQuote;
use App\Services\OrderDisplayReference;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class DeliverCustomerQuote implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60];

    public function __construct(public int $quoteId)
    {
        $this->onConnection('database')->onQueue(config('queue.customer_notifications_queue', 'customer-notifications'));
    }

    public function handle(): void
    {
        DB::transaction(function (): void {
            $quote = DB::table('customer_order_quotes')->where('id', $this->quoteId)->lockForUpdate()->first();
            if (! $quote || $quote->email_sent_at || ! AdminOrderQuote::active($quote)) {
                return;
            }
            $order = DB::table('customer_order_requests')->find($quote->order_id);
            $customer = $order ? User::query()->find($order->customer_id) : null;
            if (! $customer || $customer->is_admin || ! $customer->hasVerifiedEmail()
                || $order->status !== 'quoted' || (int) AdminOrderQuote::latest((int) $order->id)?->id !== $this->quoteId) {
                return;
            }

            $code = OrderDisplayReference::fromId((int) $order->id);
            $expires = CarbonImmutable::parse($quote->expires_at, config('app.timezone'))->setTimezone('Asia/Yangon')->format('d M Y, g:i A');
            $url = route('customer.orders.history.show', ['reference' => $order->reference]);
            $snapshot = json_decode($quote->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $body = "Your quote for order {$code} is ready.\n\nTotal: {$snapshot['total']} MMK\nValid until {$expires} (Yangon time).\nJewellery is not reserved yet.\n\nSign in to view your quote:\n{$url}\n";
            Mail::raw($body, fn ($message) => $message->to($customer->email)->subject('Quote ready · '.$code));
            DB::table('customer_order_quotes')->where('id', $this->quoteId)->update(['email_sent_at' => now()]);
        });
    }
}
