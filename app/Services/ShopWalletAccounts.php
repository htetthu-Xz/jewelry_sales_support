<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class ShopWalletAccounts
{
    public static function all(): array
    {
        return DB::table('shop_wallet_accounts')->get()->keyBy('method')->map(fn ($row) => [
            'name' => $row->account_name, 'number' => $row->account_number,
        ])->all();
    }

    public static function saveOne(string $method, ?string $name, ?string $number): void
    {
        if (! in_array($method, ['wavepay', 'kbzpay'], true)) {
            throw new \InvalidArgumentException('Unsupported wallet method.');
        }
        if (($name === null || $name === '') && ($number === null || $number === '')) {
            DB::table('shop_wallet_accounts')->where('method', $method)->delete();
            return;
        }
        DB::table('shop_wallet_accounts')->updateOrInsert(['method' => $method], ['account_name' => $name, 'account_number' => $number]);
    }

    public static function save(array $input): void
    {
        DB::transaction(function () use ($input) {
            foreach (['wavepay', 'kbzpay'] as $method) {
                $name = $input[$method.'_name'] ?? null;
                $number = $input[$method.'_number'] ?? null;
                self::saveOne($method, $name, $number);
            }
        });
    }
}
