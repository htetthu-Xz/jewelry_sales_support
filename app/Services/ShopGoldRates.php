<?php

namespace App\Services;

use App\Models\PurityGrade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShopGoldRates
{
    private const LOCAL_SERIES = ['16P' => '16peye', '15P' => '15peye'];

    public function __construct(private ReferenceGoldRates $reference) {}

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Yangon')->startOfDay();
    }

    public function grades()
    {
        return PurityGrade::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'label_en', 'label_my']);
    }

    public function missingShopGrades(CarbonImmutable $today): array
    {
        $grades = $this->grades();
        $daily = $this->daily($today->toDateString(), $grades->modelKeys());
        // The Dashboard reference panel has already refreshed the cache.
        $resolved = $this->resolve($grades, $daily, $this->reference->saleQuotes(false));

        return $grades->filter(fn ($grade) => $resolved->{$grade->id}['amount'] === null)
            ->map->only(['id', 'label_en', 'label_my'])->values()->all();
    }

    public function purities(): array
    {
        return $this->purityPayload(PurityGrade::query()->orderBy('id')->get(['id', 'code', 'label_en', 'label_my', 'is_active']));
    }

    private function purityPayload(\Illuminate\Support\Collection $grades): array
    {
        return $grades->map(fn ($grade) => $grade->only(['id', 'label_en', 'label_my', 'is_active']) + [
            'builtIn' => isset(self::LOCAL_SERIES[$grade->code]),
        ])->all();
    }

    public function settings(bool $refresh = true): array
    {
        $today = $this->today();
        $all = PurityGrade::query()->orderBy('id')->get(['id', 'code', 'label_en', 'label_my', 'is_active']);
        $grades = $all->where('is_active', true)->values();
        $daily = $this->daily($today->toDateString(), $grades->modelKeys());
        $quotes = $this->reference->saleQuotes($refresh);

        return [
            'date' => $today->toDateString(),
            'purities' => $this->purityPayload($all),
            'rows' => $grades->map(function ($grade) use ($daily, $quotes) {
                $row = $daily->get($grade->id);
                $series = self::LOCAL_SERIES[$grade->code] ?? null;

                return [
                    'grade' => $grade->only(['id', 'label_en', 'label_my']),
                    'builtIn' => $series !== null,
                    'shop' => isset($row->amount_mmk) ? (int) $row->amount_mmk : null,
                    'followsLocal' => (bool) ($row->follows_local ?? false),
                    'local' => $series ? ($quotes[$series]['sell'] ?? null) : null,
                ];
            })->all(),
            'rates' => $this->resolve($grades, $daily, $quotes),
        ];
    }

    public function saleRates(array $ids, bool $lock = false): array
    {
        $now = $this->today();
        $grades = $this->gradesFor($ids);
        $daily = $this->daily($now->toDateString(), $ids, $lock);
        $needsLocal = $daily->contains(fn ($row) => (bool) $row->follows_local);
        $resolved = $this->resolve($grades, $daily, $needsLocal ? $this->reference->saleQuotes(! $lock) : []);

        foreach (array_unique($ids) as $id) {
            $resolved->{$id} ??= $this->missing();
        }

        return ['date' => $now->toDateString(), 'rates' => $resolved];
    }

    private function gradesFor(array $ids)
    {
        return PurityGrade::query()->where('is_active', true)->whereIn('id', $ids)->get(['id', 'code']);
    }

    private function daily(string $date, array $ids, bool $lock = false)
    {
        $query = DB::table('shop_daily_gold_rates')->where('rate_date', $date)->whereIn('purity_grade_id', $ids)->orderBy('purity_grade_id');

        return ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('purity_grade_id');
    }

    private function missing(): array
    {
        return ['source' => 'missing', 'amount' => null, 'expiresAt' => null];
    }

    private function resolve(iterable $grades, $daily, array $quotes): object
    {
        $resolved = [];
        foreach ($grades as $grade) {
            $row = $daily->get($grade->id);
            $series = self::LOCAL_SERIES[$grade->code] ?? null;
            $quote = $series ? ($quotes[$series] ?? null) : null;
            if (($row->follows_local ?? false) && $quote) {
                // Keep the internal source code compatible with existing sales and receipt snapshots.
                $resolved[$grade->id] = ['source' => 'setlive', 'amount' => $quote['sell'], 'expiresAt' => $quote['expiresAt'], 'series' => $series];
            } elseif (isset($row->amount_mmk) && ! $row->follows_local) {
                $resolved[$grade->id] = ['source' => 'shop', 'amount' => (int) $row->amount_mmk, 'expiresAt' => null];
            } else {
                $resolved[$grade->id] = $this->missing();
            }
        }

        return (object) $resolved;
    }

    public function saveDaily(string $date, array $rows): void
    {
        DB::transaction(function () use ($date, $rows): void {
            $this->requireToday($date);
            $ids = array_column($rows, 'grade');
            $active = PurityGrade::query()->where('is_active', true)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
            if ($active->count() !== count($ids)) {
                throw ValidationException::withMessages(['rows' => 'A purity grade is no longer active.']);
            }
            $this->requireToday($date);
            foreach ($rows as $row) {
                $this->writeDaily($date, $row['grade'], $row['value'], false);
            }
        });
    }

    public function followLocal(string $date, int $id, int $expected): void
    {
        $this->requireToday($date);
        // Do network work before taking row locks.
        $this->reference->saleQuotes();
        DB::transaction(function () use ($date, $id, $expected): void {
            $grade = PurityGrade::query()->whereKey($id)->where('is_active', true)->lockForUpdate()->first();
            $series = self::LOCAL_SERIES[$grade?->code] ?? null;
            if ($series === null) {
                throw ValidationException::withMessages(['grade' => 'This purity does not support a local rate.']);
            }
            $quote = $this->reference->saleQuotes(false)[$series] ?? null;
            $this->requireToday($date);
            if (! $quote || $quote['sell'] !== $expected) {
                abort(409);
            }
            $this->writeDaily($date, $id, null, true);
        });
    }

    private function requireToday(string $date): void
    {
        abort_unless($date === $this->today()->toDateString(), 409);
    }

    private function writeDaily(string $date, int $id, ?int $amount, bool $follow): void
    {
        $now = now();
        DB::table('shop_daily_gold_rates')->upsert([[
            'rate_date' => $date, 'purity_grade_id' => $id, 'amount_mmk' => $amount, 'follows_local' => $follow,
            'created_at' => $now, 'updated_at' => $now,
        ]], ['rate_date', 'purity_grade_id'], ['amount_mmk', 'follows_local', 'updated_at']);
    }
}
