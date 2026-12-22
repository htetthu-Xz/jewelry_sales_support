<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendCustomerVerificationEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [15, 60];

    public function __construct(public int $customerId, public string $emailFingerprint)
    {
        $this->onQueue(config('queue.customer_verification_queue'));
    }

    public function handle(): void
    {
        $customer = User::query()->find($this->customerId);

        if (! $customer || $customer->is_admin !== false || $customer->hasVerifiedEmail()
            || hash('sha256', $customer->getEmailForVerification()) !== $this->emailFingerprint) {
            return;
        }

        $customer->sendEmailVerificationNotification();
    }
}
