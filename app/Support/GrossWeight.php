<?php

namespace App\Support;

use InvalidArgumentException;

final class GrossWeight
{
    public static function toHundredths(string $kyattha, string $pae, string $yway): int
    {
        if (! preg_match('/^(0|[1-9][0-9]{0,9})$/D', $kyattha)
            || ! preg_match('/^(?:[0-9]|1[0-5])$/D', $pae)
            || ! preg_match('/^[0-7](?:\.[0-9]{1,2})?$/D', $yway)) {
            throw new InvalidArgumentException('Invalid gross weight.');
        }

        [$whole, $fraction] = array_pad(explode('.', $yway, 2), 2, '');
        $total = ((int) $kyattha * 12800) + ((int) $pae * 800) + ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

        if ($total < 1) {
            throw new InvalidArgumentException('Gross weight must be positive.');
        }

        return $total;
    }

    public static function parts(int $hundredths): array
    {
        $kyattha = intdiv($hundredths, 12800);
        $remainder = $hundredths % 12800;
        $pae = intdiv($remainder, 800);
        $yway = $remainder % 800;

        return ['kyattha' => $kyattha, 'pae' => $pae, 'yway' => sprintf('%d.%02d', intdiv($yway, 100), $yway % 100)];
    }
}
