<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use Throwable;

final class CustomerInbox
{
    public const EMAIL_VERIFIED = 'account.email_verified';
    public const ORDER_RECEIVED = 'order.request_received';
    public const COD_DISPATCHED = 'order.cod_dispatched';
    public const COD_DELIVERED = 'order.cod_delivered';
    public const ORDER_EXCEPTION = 'order.exception';
    public const PICKUP_PAID = 'order.pickup_paid';
    public const PICKUP_COLLECTED = 'order.pickup_collected';
    public const PICKUP_REVIEW = 'order.pickup_review';
    public const PICKUP_EXPIRED = 'order.pickup_expired';
    public const PICKUP_SOLD = 'order.pickup_sold';
    public const QUOTE_READY = 'order.quote_ready';
    public const QUOTE_EXPIRED = 'order.quote_expired';

    public static function enqueue(User $customer, string $kind, ?string $reference = null): void
    {
        try {
            Bus::dispatch(new RecordCustomerNotification($customer->getKey(), $kind, $reference));
        } catch (Throwable $error) {
            report($error);
        }
    }

    public function snapshot(User $customer): array
    {
        $notifications = $customer->notifications();
        return [
            'unread' => (clone $notifications)->whereNull('read_at')->count(),
            'items' => $notifications->reorder()->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
                ->latest('created_at')->orderByDesc('id')->limit(10)->get(),
        ];
    }

    public function target(DatabaseNotification $notification): string
    {
        $reference = $notification->data['reference'] ?? null;

        return match ($notification->type) {
            self::ORDER_RECEIVED, self::QUOTE_READY, self::QUOTE_EXPIRED, self::COD_DISPATCHED, self::COD_DELIVERED, self::PICKUP_PAID, self::PICKUP_COLLECTED, self::PICKUP_REVIEW, self::PICKUP_EXPIRED, self::PICKUP_SOLD, self::ORDER_EXCEPTION => is_string($reference) && Str::isUlid($reference)
                ? route('customer.orders.history.show', compact('reference'))
                : route('customer.orders.history'),
            default => route('customer.account'),
        };
    }
}
