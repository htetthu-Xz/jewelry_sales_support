<?php

namespace Tests\Feature;

use App\Services\ReferenceGoldRates;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReferenceGoldRatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function response(bool $stale = false): array
    {
        return ['result' => 1, 'data' => [[
            'series' => ['kind' => 'myanmar_gold', 'code' => '16peye', 'quote_currency' => 'MMK', 'unit' => 'kyattha'],
            'quote' => ['buy' => '10050000', 'sell' => '10120000', 'sell_change' => '20000', 'recorded_at' => now()->toIso8601String()],
            'stale' => $stale,
        ]]];
    }

    public function test_fresh_and_cached_reference_quote_is_sanitized(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::response($this->response())]);
        $service = app(ReferenceGoldRates::class);

        $first = $service->get();
        $this->assertSame('current', $first['status']);
        $this->assertSame('16 Pae Yay', $first['rates'][0]['labelEn']);
        $this->assertSame('၁၆ ပဲရည်', $first['rates'][0]['labelMy']);
        $this->assertSame(10050000, $first['rates'][0]['buy']);
        $this->assertArrayNotHasKey('series', $first['rates'][0]);
        $this->assertSame($first, $service->get());
        Http::assertSentCount(1);
    }

    public function test_outage_uses_stale_last_good_without_sample_quote(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::sequence()
            ->push($this->response())->push([], 503)]);
        $service = app(ReferenceGoldRates::class);
        $this->assertSame('current', $service->get()['status']);
        Cache::forget('setlive.gold.v2.fresh');
        Cache::forget('setlive.gold.v2.cooldown');
        $this->assertSame('stale', $service->get()['status']);
        $this->assertSame('stale', $service->get()['status']);
        Http::assertSentCount(2);
    }

    public function test_provider_stale_flag_is_preserved(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::response($this->response(true))]);
        $this->assertSame('stale', app(ReferenceGoldRates::class)->get()['status']);
    }

    public function test_malformed_or_unknown_quotes_are_unavailable(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        $invalid = $this->response();
        $invalid['data'][0]['series']['code'] = 'unknown';
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::response($invalid)]);
        $this->assertSame(['status' => 'unavailable', 'rates' => []], app(ReferenceGoldRates::class)->get());
    }

    public function test_missing_key_does_not_request_provider(): void
    {
        $this->assertSame(['status' => 'unavailable', 'rates' => []], app(ReferenceGoldRates::class)->get());
        Http::assertNothingSent();
    }

    public function test_all_four_allowlisted_grades_are_ordered_and_distinct(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        $body = $this->response();
        $rows = [];
        foreach ([
            ['new-15peye', 'myanmar-gold-new-15peye'],
            ['15peye', null],
            ['new-16peye', 'myanmar-gold-new-16peye'],
            ['16peye', null],
        ] as [$code, $slug]) {
            $row = $body['data'][0];
            $row['series']['code'] = $code;
            $row['series']['slug'] = $slug;
            $rows[] = $row;
        }
        $body['data'] = $rows;
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::response($body)]);

        $rates = app(ReferenceGoldRates::class)->get()['rates'];
        $this->assertSame(['16peye', '15peye', 'new-16peye', 'new-15peye'], array_column($rates, 'code'));
        $this->assertSame(['16 Pae Yay', '15 Pae Yay', 'New 16 Pae Yay', 'New 15 Pae Yay'], array_column($rates, 'labelEn'));
    }

    public function test_manual_refresh_observes_cooldown_then_bypasses_fresh_cache(): void
    {
        config()->set('services.setlive.key', 'synthetic-test-key');
        Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::sequence()
            ->push($this->response())->push($this->response())]);
        $service = app(ReferenceGoldRates::class);
        $service->get();
        $this->assertSame('cooldown', $service->refresh()['feedback']);
        Cache::forget('setlive.gold.v2.cooldown');
        $this->assertSame('completed', $service->refresh()['feedback']);
        Http::assertSentCount(2);
    }
}
