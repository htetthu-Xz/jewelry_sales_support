<?php

namespace App\Services;

use App\Jobs\RecordCustomerNotification;
use App\Models\InventoryItem;
use App\Models\User;
use Brick\Math\BigInteger;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompletePickupPayment
{
    public static function state(object $acceptance): array
    {
        $pickup = DB::table('customer_order_pickups')->where('acceptance_id', $acceptance->id)->first();
        $attempt = DB::table('customer_order_wallet_attempts')->where('acceptance_id', $acceptance->id)->latest('id')->first();
        $overdue = ! CarbonImmutable::parse($acceptance->due_at, 'UTC')->isFuture();
        $manualIssue = OrderExceptions::paymentIssue($acceptance->order_id);
        $status = $pickup?->sale_id ? ($pickup->collected_at ? 'collected' : 'ready_pickup')
            : (($manualIssue || in_array($attempt?->status, ['pending','unresolved'], true)) ? 'payment_review' : ($overdue ? 'payment_expired' : 'accepted'));
        return ['pickup' => $pickup, 'attempt' => $attempt, 'overdue' => $overdue, 'status' => $status, 'manualIssue' => $manualIssue];
    }

    private function accepted(string $reference, bool $lock = false, ?User $customer = null): array
    {
        $order = DB::table('customer_order_requests')->where('reference', $reference)
            ->when($customer, fn ($q) => $q->where('customer_id', $customer->id))
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($order && $order->fulfilment === 'pickup', 404);
        $acceptance = DB::table('customer_order_acceptances')->where('order_id', $order->id)->whereNull('retired_at')->first();
        if ($order->status !== 'accepted' || ! $acceptance) {
            $this->reject('This order does not have an accepted pickup quote.');
        }
        return [$order, $acceptance];
    }

    public function submit(User $customer, string $reference, array $input): bool
    {
        try {
            return DB::transaction(function () use ($customer, $reference, $input) {
                [$order, $acceptance] = $this->accepted($reference, true, $customer);
                OrderExceptions::requireCurrent($acceptance,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
                $state = self::state($acceptance);
                if (! $customer->hasVerifiedEmail() || $state['manualIssue'] || $state['overdue'] || $state['pickup']?->sale_id || in_array($state['attempt']?->status, ['pending','unresolved'], true)) {
                    $this->reject('Payment reference cannot be submitted for this order right now.');
                }
                $merchant = ShopWalletAccounts::all()[$input['method']] ?? null;
                if (! $merchant || ! hash_equals(hash('sha256', json_encode($merchant)), $input['merchant_key'])) {
                    $this->reject('Payment account changed or is not configured. Check the current details.');
                }
                DB::table('customer_order_wallet_attempts')->insert([
                    'acceptance_id' => $acceptance->id, 'method' => $input['method'],
                    'reference' => strtoupper(trim($input['transaction_reference'])),
                    'merchant_snapshot' => json_encode($merchant, JSON_THROW_ON_ERROR),
                    'status' => 'pending', 'submitted_at' => now(),
                ]);
                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->reject('This payment reference has already been submitted. Contact the shop if necessary.');
        }
    }

    public function review(User $admin, string $reference, array $input): bool
    {
        if ($input['decision'] === 'verify') {
            return $this->settle($admin, $reference, $input);
        }
        return DB::transaction(function () use ($admin, $reference, $input) {
            [$order, $acceptance] = $this->accepted($reference, true);
            OrderExceptions::requireCurrent($acceptance,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            $state = self::state($acceptance);
            $attempt = $state['attempt'];
            if ($state['pickup']?->sale_id || ! $attempt || (int) $attempt->id !== (int) $input['attempt_id'] || ! in_array($attempt->status, ['pending','unresolved'], true)) {
                $this->reject('This payment review is no longer active.');
            }
            if ($input['decision'] === 'reject' && empty($input['no_funds'])) {
                $this->reject('Confirm that no funds were received before rejecting.');
            }
            DB::table('customer_order_wallet_attempts')->where('id', $attempt->id)->update([
                'status' => $input['decision'] === 'reject' ? 'rejected' : 'unresolved',
                'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'reason' => $input['reason'],
            ]);
            $this->notify($order, CustomerInbox::PICKUP_REVIEW, (int) $attempt->id);
            return true;
        }, 3);
    }

    public function settle(User $admin, string $reference, array $input): bool
    {
        return DB::transaction(function () use ($admin, $reference, $input) {
            [, $before] = $this->accepted($reference);
            $quote = app(CompleteCodDelivery::class)->quote($before);
            $ids = array_map('intval', array_column($quote['items'], 'inventoryId'));
            $items = InventoryItem::query()->whereKey($ids)->with('purityGrade')->orderBy('item_code')->lockForUpdate()->get()->keyBy('id');
            [$order, $acceptance] = $this->accepted($reference, true);
            if ((int) $before->id !== (int) $acceptance->id) {
                $this->reject('This order changed. Reopen it before recording payment.');
            }
            OrderExceptions::requireCurrent($acceptance,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
            $state = self::state($acceptance);
            if ($state['pickup']?->sale_id) {
                return false;
            }
            if ($state['manualIssue']) $this->reject('Resolve the recorded payment issue before settlement.');
            $attempt = $state['attempt'];
            $wallet = isset($input['attempt_id']);
            if ($wallet) {
                if (! $attempt || (int) $attempt->id !== (int) $input['attempt_id'] || ! in_array($attempt->status, ['pending','unresolved'], true)
                    || CarbonImmutable::parse($attempt->submitted_at, 'UTC')->gte(CarbonImmutable::parse($acceptance->due_at, 'UTC'))) {
                    $this->reject('No timely payment reference is available for verification.');
                }
                if ($input['amount'] !== (string) $quote['total']) {
                    $this->reject('The merchant payment must match the full order total exactly.');
                }
                $payment = ['method' => $attempt->method, 'amount_mmk' => $quote['total'], 'details' => json_encode(['reference' => $attempt->reference], JSON_THROW_ON_ERROR)];
            } else {
                if ($state['overdue'] || in_array($attempt?->status, ['pending','unresolved'], true)) {
                    $this->reject('Cash settlement is not available while payment is overdue or under review.');
                }
                $payment = app(SalePayments::class)->settle(['method' => 'cash', 'received' => $input['amount']], BigInteger::of($quote['total']));
            }
            $saleId = app(PostAcceptedOrderSale::class)->post($admin, $order, $acceptance, $quote, $items, $ids, $payment, 'pickup');
            DB::table('customer_order_pickups')->insert([
                'acceptance_id' => $acceptance->id, 'sale_id' => $saleId,
                'collected_by' => $wallet ? null : $admin->id, 'collected_at' => $wallet ? null : now(),
            ]);
            if ($wallet) {
                DB::table('customer_order_wallet_attempts')->where('id', $attempt->id)->update([
                    'status' => 'verified', 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                ]);
            }
            $this->notify($order, $wallet ? CustomerInbox::PICKUP_PAID : CustomerInbox::PICKUP_COLLECTED);
            return true;
        }, 3);
    }

    public function collect(User $admin, string $reference, ?int $acceptanceId = null): bool
    {
        return DB::transaction(function () use ($admin, $reference, $acceptanceId) {
            [$order, $acceptance] = $this->accepted($reference, true);
            OrderExceptions::requireCurrent($acceptance,$acceptanceId);
            $pickup = self::state($acceptance)['pickup'];
            if (! $pickup?->sale_id) {
                $this->reject('Confirm full payment before collection.');
            }
            if ($pickup->collected_at) {
                return false;
            }
            DB::table('customer_order_pickups')->where('acceptance_id', $acceptance->id)->update(['collected_at' => now(), 'collected_by' => $admin->id]);
            $this->notify($order, CustomerInbox::PICKUP_COLLECTED);
            return true;
        }, 3);
    }

    private function notify(object $order, string $kind, ?int $attemptId = null): void
    {
        RecordCustomerNotification::dispatch((int) $order->customer_id, $kind, $order->reference, $attemptId)->afterCommit();
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
