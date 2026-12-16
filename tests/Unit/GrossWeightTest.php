<?php

namespace Tests\Unit;

use App\Support\GrossWeight;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GrossWeightTest extends TestCase
{
    public function test_exact_conversion_and_round_trip(): void
    {
        $this->assertSame(14725, GrossWeight::toHundredths('1', '2', '3.25'));
        $this->assertSame(['kyattha' => 1, 'pae' => 2, 'yway' => '3.25'], GrossWeight::parts(14725));
        $this->assertSame(1, GrossWeight::toHundredths('0', '0', '0.01'));
    }

    #[DataProvider('invalidWeights')]
    public function test_rejects_invalid_boundaries(string $kyattha, string $pae, string $yway): void
    {
        $this->expectException(InvalidArgumentException::class);
        GrossWeight::toHundredths($kyattha, $pae, $yway);
    }

    public static function invalidWeights(): array
    {
        return [
            ['0', '0', '0'], ['-1', '0', '0'], ['0', '16', '0'], ['0', '0', '8'],
            ['0', '0', '7.999'], ['1.5', '0', '0'], ['10000000000', '0', '0'],
        ];
    }
}
