<?php

namespace App\Services;

use Brick\Math\BigInteger;
use Illuminate\Validation\ValidationException;

final class SalePayments
{
    public function settle(array $payment, BigInteger $due): array
    {
        return match ($payment['method']) {
            'cash' => $this->cash($payment, $due),
            default => throw ValidationException::withMessages(['payment.method' => 'Unsupported payment method.']),
        };
    }

    private function cash(array $payment, BigInteger $due): array
    {
        $received = BigInteger::of($payment['received']);
        if ($received->isLessThan($due)) {
            throw ValidationException::withMessages(['payment.received' => 'Cash received must cover the total.']);
        }

        return [
            'method' => 'cash',
            'amount_mmk' => (string) $due,
            'details' => json_encode(['received' => (string) $received, 'change' => (string) $received->minus($due)], JSON_THROW_ON_ERROR),
        ];
    }
}
