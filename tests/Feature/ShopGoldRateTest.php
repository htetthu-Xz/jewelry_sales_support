<?php

namespace Tests\Feature;

use App\Models\PurityGrade;
use App\Models\User;
use App\Services\ShopGoldRates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopGoldRateTest extends TestCase
{
    public function test_only_admins_can_manage_rates_and_purities(): void
    {
        $this->get('/shop-rates')->assertRedirect('/admin/login');
        $this->get('/shop-rates/purities')->assertRedirect('/admin/login');
        $this->patchJson('/shop-rates/local', [])->assertUnauthorized();
        $this->postJson('/shop-rates/purities', [])->assertUnauthorized();
        $this->withTransaction(function (): void {
            $this->actingAs(User::factory()->create());
            $this->get('/shop-rates')->assertForbidden();
            $this->get('/shop-rates/purities')->assertForbidden();
            $this->patchJson('/shop-rates', [])->assertForbidden();
            $this->patchJson('/shop-rates/local', [])->assertForbidden();
            $this->patchJson('/shop-rates/purities/1', [])->assertForbidden();
        });
    }

    public function test_followed_rates_track_the_quote_until_manual_override_or_yangon_midnight(): void
    {
        $this->withTransaction(function (): void {
            $this->actingAs(User::factory()->create(['is_admin' => true]));
            $this->travelTo(CarbonImmutable::parse('2030-05-05T17:20:00Z'));
            $grade = PurityGrade::query()->where('code', '15P')->firstOrFail();
            $grade->update(['is_active' => true]);
            $id = $grade->id;
            config()->set('services.setlive.key', 'synthetic');
            Http::fake(['https://setlive.myanmarnode.com/api/v1/market-prices/gold' => Http::sequence()
                ->push($this->quote(9900000))->push($this->quote(10000000))->push($this->quote(10100000))]);
            $selection = ['date' => '2030-05-05', 'grade' => $id, 'amount' => 9900000];

            $this->patchJson('/shop-rates/local', array_replace($selection, ['amount' => 42]))->assertConflict();
            $this->patchJson('/shop-rates/local', $selection)->assertOk()->assertJsonPath("rates.$id.amount", 9900000);
            $this->assertDatabaseHas('shop_daily_gold_rates', ['rate_date' => '2030-05-05', 'purity_grade_id' => $id, 'follows_local' => 1, 'amount_mmk' => null]);
            $this->assertNotContains($id, array_column(app(ShopGoldRates::class)->missingShopGrades(app(ShopGoldRates::class)->today()), 'id'));

            Cache::flush();
            $this->postJson('/sales/rates', ['grades' => [$id]])->assertOk()->assertJsonPath("rates.$id.amount", 10000000);
            $this->patchJson('/shop-rates', ['date' => '2030-05-05', 'rows' => [['grade' => $id, 'value' => 10500000]]])
                ->assertOk()->assertJsonPath("rates.$id.source", 'shop')->assertJsonPath("rates.$id.amount", 10500000);
            $this->assertDatabaseHas('shop_daily_gold_rates', ['rate_date' => '2030-05-05', 'purity_grade_id' => $id, 'follows_local' => 0, 'amount_mmk' => 10500000]);
            $this->patchJson('/shop-rates/local', array_replace($selection, ['amount' => 10000000]))->assertOk();

            $this->travelTo(CarbonImmutable::parse('2030-05-05T17:30:00Z'));
            $this->postJson('/sales/rates', ['grades' => [$id]])->assertOk()->assertJsonPath('date', '2030-05-06')
                ->assertJsonPath("rates.$id.source", 'missing');
            $this->patchJson('/shop-rates/local', $selection)->assertConflict();
            $this->assertDatabaseHas('shop_daily_gold_rates', ['rate_date' => '2030-05-05', 'purity_grade_id' => $id, 'follows_local' => 1]);
        });
    }

    public function test_custom_purity_is_manual_only_and_default_identity_cannot_be_edited(): void
    {
        $this->withTransaction(function (): void {
            $this->actingAs(User::factory()->create(['is_admin' => true]));
            $this->travelTo(CarbonImmutable::parse('2030-05-05T04:00:00Z'));
            $default = PurityGrade::query()->where('code', '16P')->firstOrFail();
            $this->get('/shop-rates/purities')->assertOk()->assertViewHas('screen', 'shop-rates-purities')
                ->assertViewHas('payload', function (array $payload): bool {
                    $defaults = array_filter($payload['purities'], fn (array $grade) => $grade['builtIn']);
                    return count($defaults) === 2;
                });
            $this->postJson('/shop-rates/purities', ['label_en' => 'Synthetic Grade', 'label_my' => 'Synthetic MY'])
                ->assertOk()->assertJsonFragment(['label_en' => 'Synthetic Grade', 'builtIn' => false, 'is_active' => true]);
            $grade = PurityGrade::query()->where('label_en', 'Synthetic Grade')->firstOrFail();
            $id = $grade->id;
            $this->patchJson('/shop-rates/local', ['date' => '2030-05-05', 'grade' => $id, 'amount' => 9900000])->assertUnprocessable();
            $this->patchJson('/shop-rates', ['date' => '2030-05-05', 'rows' => [['grade' => $id, 'value' => 0]]])->assertUnprocessable();
            $this->assertContains($id, array_column(app(ShopGoldRates::class)->missingShopGrades(app(ShopGoldRates::class)->today()), 'id'));
            $this->patchJson('/shop-rates', ['date' => '2030-05-05', 'rows' => [['grade' => $id, 'value' => 7600000]]])
                ->assertOk()->assertJsonPath("rates.$id.amount", 7600000);
            $this->patchJson('/shop-rates/purities/'.$default->id, ['is_active' => false, 'label_en' => 'Renamed'])->assertOk();
            $this->assertSame($default->label_en, $default->fresh()->label_en);
            $this->assertFalse($default->fresh()->is_active);
            $this->patchJson('/shop-rates', ['date' => '2030-05-05', 'rows' => [['grade' => $default->id, 'value' => 123]]])->assertUnprocessable();
            $this->postJson('/sales/rates', ['grades' => [$default->id]])->assertOk()
                ->assertJsonPath("rates.{$default->id}.source", 'missing');
        });
    }

    private function quote(int $sell): array
    {
        return ['result' => 1, 'data' => [[
            'series' => ['code' => '15peye', 'kind' => 'myanmar_gold', 'quote_currency' => 'MMK', 'unit' => 'kyattha'],
            'quote' => ['buy' => '9800000', 'sell' => (string) $sell, 'sell_change' => '0', 'recorded_at' => '2030-05-05T17:15:00Z'],
            'stale' => false,
        ]]];
    }

    private function withTransaction(callable $callback): void
    {
        $connection = DB::connection();
        self::assertSame('mysql', $connection->getDriverName());
        self::assertSame('jewelry_sales', $connection->getDatabaseName());
        self::assertContains($connection->getConfig('host'), ['127.0.0.1', 'localhost', '::1']);
        self::assertSame('array', config('cache.default'));
        config()->set('services.setlive.key', null);
        DB::beginTransaction();
        try {
            $callback();
        } finally {
            DB::rollBack();
            $this->travelBack();
        }
    }
}
