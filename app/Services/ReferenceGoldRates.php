<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ReferenceGoldRates
{
    private const ENDPOINT = 'https://setlive.myanmarnode.com/api/v1/market-prices/gold';

    private const GRADES = [
        '16peye' => ['code' => '16peye', 'labelEn' => '16 Pae Yay', 'labelMy' => '၁၆ ပဲရည်'],
        '15peye' => ['code' => '15peye', 'labelEn' => '15 Pae Yay', 'labelMy' => '၁၅ ပဲရည်'],
        'new-16peye' => ['code' => 'new-16peye', 'labelEn' => 'New 16 Pae Yay', 'labelMy' => '၁၆ ပဲရည် အသစ်'],
        'new-15peye' => ['code' => 'new-15peye', 'labelEn' => 'New 15 Pae Yay', 'labelMy' => '၁၅ ပဲရည် အသစ်'],
    ];

    private const FRESH = 'setlive.gold.v2.fresh';

    private const LAST_GOOD = 'setlive.gold.v2.last_good';

    private const COOLDOWN = 'setlive.gold.v2.cooldown';

    public function get(): array
    {
        $key = config('services.setlive.key');
        if (! is_string($key) || trim($key) === '') {
            return ['status' => 'unavailable', 'rates' => []];
        }

        $fresh = Cache::get(self::FRESH);
        if (is_array($fresh)) {
            return $this->present($fresh);
        }

        if (Cache::has('setlive.gold.backoff') || ! Cache::add(self::COOLDOWN, true, now()->addSeconds(20))) {
            return $this->fallback();
        }

        $this->fetch(trim($key));

        return $this->fallback();
    }

    public function series(): array
    {
        return array_values(self::GRADES);
    }

    public function saleQuotes(bool $refresh = true): array
    {
        // Missing credentials, outage, or expired cache must not promote the last-good reference.
        $key = config('services.setlive.key');
        if (! is_string($key) || trim($key) === '') {
            return [];
        }

        if ($refresh) {
            $this->get();
        }
        $cached = Cache::get(self::FRESH, []);
        $quotes = [];
        foreach ($cached as $quote) {
            $expires = CarbonImmutable::parse($quote['recordedAt'])->addHours(24);
            if (! $quote['stale'] && $quote['sell'] > 0 && $expires->isFuture()) {
                $quotes[$quote['code']] = [
                    'sell' => $quote['sell'],
                    'expiresAt' => $expires->toIso8601String(),
                ];
            }
        }

        return $quotes;
    }

    public function refresh(): array
    {
        $key = config('services.setlive.key');
        if (! is_string($key) || trim($key) === '') {
            return ['goldRates' => $this->fallback(), 'feedback' => 'unavailable'];
        }
        if (Cache::has('setlive.gold.backoff')) {
            return ['goldRates' => $this->fallback(), 'feedback' => 'backoff'];
        }
        if (! Cache::add(self::COOLDOWN, true, now()->addSeconds(20))) {
            return ['goldRates' => $this->fallback(), 'feedback' => 'cooldown'];
        }

        $success = $this->fetch(trim($key));

        return ['goldRates' => $this->fallback(), 'feedback' => $success ? 'completed' : 'failed'];
    }

    private function fetch(string $key): bool
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => $key])
                ->acceptJson()->withoutRedirecting()->timeout(4)->get(self::ENDPOINT);
            if ($response->successful()) {
                $rates = $this->normalize($response->json());
                if ($rates !== []) {
                    Cache::put(self::FRESH, $rates, now()->addMinutes(3));
                    Cache::put(self::LAST_GOOD, $rates, now()->addHours(24));

                    return true;
                }
            }
        } catch (Throwable) {
            // No raw provider response or credential is logged.
        }
        Cache::put('setlive.gold.backoff', true, now()->addMinute());

        return false;
    }

    private function fallback(): array
    {
        $fresh = Cache::get(self::FRESH);
        if (is_array($fresh)) {
            return $this->present($fresh);
        }
        $lastGood = Cache::get(self::LAST_GOOD);
        if (is_array($lastGood)) {
            return $this->present($lastGood, true);
        }
        $old = Cache::get('setlive.gold.last_good');

        return is_array($old) ? $this->present($old, true) : ['status' => 'unavailable', 'rates' => []];
    }

    private function present(array $rates, bool $outage = false): array
    {
        $stale = $outage;
        foreach ($rates as $rate) {
            $stale = $stale || $rate['stale'] || CarbonImmutable::parse($rate['recordedAt'])->lt(now()->subHours(24));
        }

        return ['status' => $stale ? 'stale' : 'current', 'rates' => $rates];
    }

    private function normalize(mixed $body): array
    {
        if (! is_array($body) || ($body['result'] ?? null) !== 1 || ! is_array($body['data'] ?? null)) {
            return [];
        }

        $rates = [];
        foreach ($body['data'] as $row) {
            if (! is_array($row) || ! is_array($row['series'] ?? null) || ! is_array($row['quote'] ?? null)) {
                continue;
            }
            $series = $row['series'];
            $quote = $row['quote'];
            $code = $series['code'] ?? null;
            $slug = $series['slug'] ?? null;
            $grade = is_string($code) && isset(self::GRADES[$code]) ? $code : null;
            if ($grade === null && in_array($slug, ['new-16peye', 'myanmar-gold-new-16peye'], true)) {
                $grade = 'new-16peye';
            }
            if ($grade === null && in_array($slug, ['new-15peye', 'myanmar-gold-new-15peye'], true)) {
                $grade = 'new-15peye';
            }
            if ($grade === null || ($series['kind'] ?? null) !== 'myanmar_gold'
                || ($series['quote_currency'] ?? null) !== 'MMK' || ($series['unit'] ?? null) !== 'kyattha'
                || ! is_bool($row['stale'] ?? null)) {
                continue;
            }
            $buy = $this->wholeMmk($quote['buy'] ?? null);
            $sell = $this->wholeMmk($quote['sell'] ?? null);
            $change = $this->wholeMmk($quote['sell_change'] ?? null, true);
            try {
                $recordedAt = is_string($quote['recorded_at'] ?? null)
                    && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $quote['recorded_at'])
                    ? CarbonImmutable::parse($quote['recorded_at'])->toIso8601String() : null;
            } catch (Throwable) {
                $recordedAt = null;
            }
            if ($buy === null || $sell === null || $change === null || $recordedAt === null
                || CarbonImmutable::parse($recordedAt)->isFuture()) {
                continue;
            }
            $rates[$grade] = self::GRADES[$grade] + [
                'buy' => $buy, 'sell' => $sell, 'change' => $change,
                'recordedAt' => $recordedAt, 'stale' => $row['stale'],
            ];
        }

        $ordered = [];
        foreach (self::GRADES as $grade => $label) {
            if (isset($rates[$grade])) {
                $ordered[] = $rates[$grade];
            }
        }

        return $ordered;
    }

    private function wholeMmk(mixed $value, bool $signed = false): ?int
    {
        if (! is_string($value) || ! preg_match($signed ? '/^-?\d{1,12}(?:\.0{1,2})?$/' : '/^\d{1,12}(?:\.0{1,2})?$/', $value)) {
            return null;
        }

        $amount = (int) $value;

        return abs($amount) <= 999999999999 ? $amount : null;
    }
}
