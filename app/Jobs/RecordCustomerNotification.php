<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

final class RecordCustomerNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $customerId, public string $kind, public ?string $reference = null, public ?int $quoteId = null)
    {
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

        DB::table('notifications')->upsert([[
            'id' => hash('sha256', $customer->getKey().'|'.$this->kind.'|'.$this->reference.($this->quoteId === null ? '' : '|'.$this->quoteId)),
            'type' => $this->kind,
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->getKey(),
            'data' => json_encode(['reference' => $this->reference], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['id'], ['id']);
    }
}
