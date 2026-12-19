<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ShopReceiptProfile
{
    private const ID = 1;

    public function current(): ?array
    {
        $profile = DB::table('shop_receipt_profiles')->where('id', self::ID)->first(['name', 'address', 'phone']);

        return $profile ? (array) $profile : null;
    }

    public function save(array $profile): void
    {
        DB::table('shop_receipt_profiles')->upsert([
            ['id' => self::ID, 'name' => $profile['name'], 'address' => $profile['address'] ?? null, 'phone' => $profile['phone'] ?? null],
        ], ['id'], ['name', 'address', 'phone']);
    }
}
