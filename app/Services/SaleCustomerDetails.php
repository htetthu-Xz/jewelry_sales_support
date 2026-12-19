<?php

namespace App\Services;

final class SaleCustomerDetails
{
    public static function phoneDigits(string $value): string
    {
        return preg_replace('/[^0-9]/', '', strtr($value, array_combine(
            mb_str_split('၀၁၂၃၄၅၆၇၈၉'),
            range(0, 9),
        )));
    }

    public static function maskedPhone(?string $phone): ?string
    {
        return $phone === null ? null : '••• '.substr($phone, -3);
    }
}
