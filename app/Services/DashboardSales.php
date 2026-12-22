<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class DashboardSales
{
    public function overview(CarbonImmutable $today, ?\App\Models\User $actor = null): array
    {
        $days = array_map(fn (int $i) => $today->subDays(6 - $i), range(0, 6));
        $dayEnds = array_map(fn (CarbonImmutable $day) => $day->addDay()->utc(), $days);

        // Explicit Yangon-day boundaries avoid depending on the database session time zone for grouping.
        $cases = implode(' ', array_map(fn (int $i) => "WHEN sold_at < ? THEN $i", range(0, 6)));
        $totals = SaleVisibility::query($actor)
            ->where('sold_at', '>=', $days[0]->utc())->where('sold_at', '<', $dayEnds[6])
            ->selectRaw("CASE $cases END AS day_index, SUM(total_mmk) AS amount, COUNT(*) AS receipts", $dayEnds)
            ->groupBy('day_index')->get()->keyBy('day_index');

        $todaySaleIds = SaleVisibility::query($actor)->select('id')
            ->where('sold_at', '>=', $today->utc())->where('sold_at', '<', $dayEnds[6]);
        $pieces = DB::table('sale_pieces')->whereIn('sale_id', $todaySaleIds)->count();

        $recent = SaleVisibility::query($actor)->orderByDesc('sold_at')->orderByDesc('id')->limit(5)
            ->get(['receipt_code', 'sold_at', 'total_mmk'])
            ->map(fn ($sale): array => [
                'reference' => $sale->receipt_code,
                'at' => CarbonImmutable::parse($sale->sold_at, 'UTC')->toIso8601String(),
                'amount' => (string) $sale->total_mmk,
            ])->all();

        return [
            'amount' => (string) ($totals->get(6)->amount ?? '0'),
            'receipts' => (int) ($totals->get(6)->receipts ?? 0),
            'pieces' => $pieces,
            'trend' => array_map(fn (CarbonImmutable $day, int $i): array => [
                'date' => $day->toDateString(),
                'amount' => (string) ($totals->get($i)->amount ?? '0'),
            ], $days, range(0, 6)),
            'recent' => $recent,
        ];
    }
}
