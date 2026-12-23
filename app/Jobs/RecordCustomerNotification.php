<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AdminOrderQuote;
use App\Services\CustomerInbox;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class RecordCustomerNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // Optional stable sub-event identity; old serialized jobs keep their original key.
    public ?string $eventKey = null;

    public function __construct(public int $customerId, public string $kind, public ?string $reference = null, public ?int $quoteId = null, ?string $eventKey = null)
    {
        $this->eventKey = $eventKey;
        $this->onQueue(config('queue.customer_notifications_queue', 'customer-notifications'));
    }

    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(): void
    {
        $customer = User::query()->whereKey($this->customerId)->where('is_admin', false)->first();
        if (! $customer) {
            return;
        }

        if ($this->kind === CustomerInbox::QUOTE_EXPIRED) {
            // A delayed worker must not notify about a quote already renewed or accepted.
            DB::transaction(function () use ($customer): void {
                $order = DB::table('customer_order_requests')->where('customer_id', $customer->getKey())
                    ->where('reference', $this->reference)->lockForUpdate()->first();
                if (! $order || $order->status !== 'quoted') {
                    return;
                }
                $quote = AdminOrderQuote::latest((int) $order->id, true);
                if (! $quote || (int) $quote->id !== $this->quoteId || AdminOrderQuote::active($quote)) {
                    return;
                }
                $this->record($customer);
            }, 3);
            return;
        }

        $this->record($customer);
    }

    private function record(User $customer): void
    {
        DB::table('notifications')->upsert([[
            'id' => hash('sha256', $customer->getKey().'|'.$this->kind.'|'.$this->reference.($this->quoteId === null ? '' : '|'.$this->quoteId).($this->eventKey === null ? '' : '|'.$this->eventKey)),
            'type' => $this->kind,
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->getKey(),
            'data' => json_encode(['reference' => $this->reference] + ($this->eventKey === null ? [] : ['event' => $this->eventKey]), JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['id'], ['id']);
    }
}
