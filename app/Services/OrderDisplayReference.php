<?php

namespace App\Services;

final class OrderDisplayReference
{
    public static function toId(string $code): ?int
    {
        if (! preg_match('/^SN-([0-9A-HJKMNP-TV-Z]{8,13})$/D', $code, $found)) {
            return null;
        }
        $id = 0;
        foreach (str_split($found[1]) as $letter) {
            $digit = strpos('0123456789ABCDEFGHJKMNPQRSTVWXYZ', $letter);
            if ($digit === false || $id > intdiv(PHP_INT_MAX - $digit, 32)) {
                return null;
            }
            $id = $id * 32 + $digit;
        }

        return self::fromId($id) === $code ? $id : null;
    }

    public static function fromId(int $id): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        $code = '';
        do {
            $code = $alphabet[$id % 32].$code;
            $id = intdiv($id, 32);
        } while ($id > 0);

        return 'SN-'.str_pad($code, 8, '0', STR_PAD_LEFT);
    }
}
