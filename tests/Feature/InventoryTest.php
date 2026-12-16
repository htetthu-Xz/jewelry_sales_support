<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    public function test_dashboard_counts_active_stock_and_yangon_registration_day(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00', 'Asia/Yangon'));

            try {
                $start = CarbonImmutable::parse('2026-12-16 00:00:00', 'Asia/Yangon')->utc();
                $end = $start->addDay();
                $baseAvailable = InventoryItem::query()->where('status', 'available')->count();
                $baseUnavailable = InventoryItem::query()->where('status', 'unavailable')->count();
                $baseToday = InventoryItem::query()->where('created_at', '>=', $start)
                    ->where('created_at', '<', $end)->count();
                $grade = PurityGrade::query()->firstOrFail();
                $rows = [
                    ['available', '2026-12-15 17:29:59', null],
                    ['available', '2026-12-15 17:30:00', null],
                    ['unavailable', '2026-12-16 17:29:59', null],
                    ['available', '2026-12-16 17:30:00', null],
                    ['available', '2026-12-16 06:00:00', '2026-12-16 07:00:00'],
                ];
                foreach ($rows as [$status, $created, $deleted]) {
                    DB::table('inventory_items')->insert([
                        'item_code' => 'JSS-'.strtoupper(Str::random(12)), 'name' => 'Synthetic dashboard',
                        'category' => 'ring', 'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-16',
                        'source' => 'in_house', 'gross_weight_hundredths' => 100, 'status' => $status,
                        'created_by' => $user->id, 'created_at' => $created, 'updated_at' => $created,
                        'deleted_at' => $deleted,
                    ]);
                }

                $this->get('/dashboard')->assertOk()->assertViewHas('payload', fn ($payload) => $payload['available'] === $baseAvailable + 3
                    && $payload['unavailable'] === $baseUnavailable + 1
                    && $payload['newToday'] === $baseToday + 2);
            } finally {
                $this->travelBack();
            }
        });
    }

    public function test_edit_availability_and_label_payload_preserve_identity(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->where('code', '16P')->firstOrFail();
            $name = 'Synthetic '.Str::random(10);
            $data = ['name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased', 'kyattha' => '0', 'pae' => '3', 'yway' => '2.50'];
            $this->post('/inventory', $data)->assertRedirect()->assertSessionHas('inventory_notice', 'inventory.notice.created');
            $item = InventoryItem::query()->where('name', $name)->firstOrFail();
            $code = $item->item_code;
            $this->get("/inventory/$code/edit")->assertOk()->assertViewHas('screen', 'inventory-edit');
            $this->from("/inventory/$code/edit")->put("/inventory/$code", array_replace($data, ['yway' => '8', 'status' => 'unavailable']))
                ->assertRedirect("/inventory/$code/edit")->assertSessionHasErrors('yway')->assertSessionHas('_old_input.name', $name)
                ->assertSessionMissing('inventory_notice');
            $this->assertSame('available', $item->fresh()->status);
            $this->put("/inventory/$code", array_replace($data, ['name' => $name.' revised', 'status' => 'unavailable']))
                ->assertRedirect("/inventory/$code")->assertSessionHas('inventory_notice', 'inventory.notice.updated');
            $this->assertSame($code, $item->fresh()->item_code);
            $this->assertSame('unavailable', $item->fresh()->status);
            $this->get('/inventory?status=unavailable&q='.$code)->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 1);
            $this->patch("/inventory/$code/availability", ['status' => 'available'])
                ->assertRedirect("/inventory/$code")->assertSessionHas('inventory_notice', 'inventory.notice.availability');
            $this->assertSame('available', $item->fresh()->status);
            $this->get("/inventory/$code")->assertOk()->assertViewHas('payload', function ($payload) use ($code, $name) {
                $svg = base64_decode(substr($payload['qrImage'], strlen('data:image/svg+xml;base64,')), true);

                return $payload['item']['code'] === $code && str_contains($svg, '<svg') && str_contains($payload['item']['name'], $name);
            });
            $this->get("/inventory/$code/label")->assertOk()->assertSee('0 / 3 / 2.50');
        });
    }

    public function test_inventory_routes_require_admin(): void
    {
        foreach (['/inventory', '/inventory/register', '/inventory/JSS-UNKNOWN', '/inventory/JSS-UNKNOWN/label'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
        $this->post('/inventory', [])->assertRedirect('/login');
        $this->delete('/inventory/JSS-UNKNOWN')->assertRedirect('/login');

        $this->withFixture(function (User $user): void {
            $this->actingAs($user)->get('/inventory')->assertForbidden();
            $this->actingAs($user)->get('/inventory/register')->assertForbidden();
            $this->actingAs($user)->get('/inventory/JSS-UNKNOWN/label')->assertForbidden();
            $this->actingAs($user)->post('/inventory', [])->assertForbidden();
            $this->actingAs($user)->delete('/inventory/JSS-UNKNOWN')->assertForbidden();
        });
    }

    public function test_soft_delete_retains_row_and_code_but_removes_all_active_access(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $name = 'Synthetic '.Str::random(12);
            $grade = PurityGrade::query()->firstOrFail();
            $activeBefore = InventoryItem::query()->count();
            $data = ['name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased', 'kyattha' => '1', 'pae' => '0', 'yway' => '0'];
            $this->post('/inventory', $data)->assertRedirect()->assertSessionHas('inventory_notice', 'inventory.notice.created');
            $item = InventoryItem::query()->where('name', $name)->firstOrFail();
            $this->assertSame($activeBefore + 1, InventoryItem::query()->count());
            $code = $item->item_code;
            $this->get("/inventory/$code")->assertOk()->assertSee('data-inventory-notice="inventory.notice.created"', false);
            $this->get("/inventory/$code")->assertOk()->assertDontSee('data-inventory-notice="inventory.notice.created"', false);

            $this->delete("/inventory/$code")->assertRedirect('/inventory')
                ->assertSessionHas('inventory_notice', 'inventory.notice.deleted');
            $this->assertFalse(InventoryItem::query()->where('item_code', $code)->exists());
            $this->assertSame($activeBefore, InventoryItem::query()->count());
            $this->assertNotNull(InventoryItem::withTrashed()->where('item_code', $code)->firstOrFail()->deleted_at);
            $this->get('/inventory')->assertOk()
                ->assertViewHas('payload', fn ($payload) => $payload['items']['total'] === $activeBefore)
                ->assertSee('data-inventory-notice="inventory.notice.deleted"', false);
            $this->get('/inventory?q='.$code)->assertOk()->assertViewHas('payload', fn ($payload) => $payload['items']['total'] === 0);
            $this->get('/inventory?q='.$code)->assertOk()->assertDontSee('data-inventory-notice="inventory.notice.deleted"', false);
            foreach (["/inventory/$code", "/inventory/$code/edit", "/inventory/$code/label"] as $path) {
                $this->get($path)->assertNotFound();
            }
            $this->put("/inventory/$code", array_replace($data, ['status' => 'available']))->assertNotFound();
            $this->patch("/inventory/$code/availability", ['status' => 'available'])->assertNotFound();
            $this->delete("/inventory/$code")->assertNotFound();
            $this->assertSame($code, InventoryItem::withTrashed()->where('name', $name)->firstOrFail()->item_code);
        });
    }

    public function test_two_same_design_pieces_get_distinct_codes_and_are_searchable(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $grade = PurityGrade::query()->where('code', '16P')->firstOrFail();
            $name = 'Synthetic '.Str::random(12);
            $data = [
                'name' => $name, 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '1', 'pae' => '2', 'yway' => '3.25',
            ];
            $this->post('/inventory', $data)->assertRedirect();
            $this->post('/inventory', $data)->assertRedirect();
            $items = InventoryItem::query()->where('name', $name)->where('created_by', $user->id)->get();
            $this->assertCount(2, $items);
            $this->assertNotSame($items[0]->item_code, $items[1]->item_code);
            $this->assertSame(14725, (int) $items[0]->gross_weight_hundredths);
            $this->assertSame('available', $items[0]->status);
            $this->get('/inventory/'.$items[0]->item_code)->assertOk()->assertViewHas('screen', 'inventory-detail');
            $this->get('/inventory/'.$items[0]->item_code.'/label')->assertOk()
                ->assertSee('data:image/svg+xml;base64,', false)
                ->assertSee($items[0]->item_code);
            $this->get('/inventory?q='.$items[0]->item_code)->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 1);
            $this->get('/inventory?q='.urlencode($name).'&category=ring&grade='.$grade->id)
                ->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 2);
            $this->get('/inventory?category=necklace&q='.urlencode($name))
                ->assertOk()->assertViewHas('payload', fn ($payload) => count($payload['items']['data']) === 0);
        });
    }

    public function test_invalid_weight_never_creates_a_piece(): void
    {
        $this->withFixture(function (User $user): void {
            $user->forceFill(['is_admin' => true])->save();
            $this->actingAs($user);
            $before = InventoryItem::query()->count();
            $grade = PurityGrade::query()->firstOrFail();
            $this->post('/inventory', [
                'name' => 'Synthetic invalid', 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '0', 'pae' => '0', 'yway' => '0',
            ])->assertSessionHasErrors(['yway' => 'inventory.error.weightPositive']);
            $this->assertSame($before, InventoryItem::query()->count());

            $this->from('/inventory/register')->post('/inventory', [
                'name' => 'Synthetic invalid', 'category' => 'ring', 'purity_grade_id' => $grade->id,
                'intake_date' => '2026-12-15', 'source' => 'purchased',
                'kyattha' => '1', 'pae' => '2', 'yway' => '8',
            ])->assertRedirect('/inventory/register')
                ->assertSessionHasErrors(['yway' => 'inventory.error.yway'])
                ->assertSessionHas('_old_input.name', 'Synthetic invalid')
                ->assertSessionHas('_old_input.yway', '8');
            $this->assertSame($before, InventoryItem::query()->count());
        });
    }

    public function test_database_enforces_unique_code_and_grade_foreign_key(): void
    {
        $this->withFixture(function (User $user): void {
            $grade = PurityGrade::query()->firstOrFail();
            $fields = [
                'item_code' => 'JSS-'.strtoupper(Str::random(12)), 'name' => 'Synthetic', 'category' => 'ring',
                'purity_grade_id' => $grade->id, 'intake_date' => '2026-12-15',
                'source' => 'purchased', 'gross_weight_hundredths' => 1,
                'status' => 'available', 'created_by' => $user->id,
            ];
            DB::table('inventory_items')->insert($fields);
            try {
                DB::table('inventory_items')->insert($fields);
                $this->fail('Duplicate code was accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23000', $e->getCode());
            }
            $fields['item_code'] = 'JSS-'.strtoupper(Str::random(12));
            $fields['purity_grade_id'] = 999999999;
            try {
                DB::table('inventory_items')->insert($fields);
                $this->fail('Unknown grade was accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23000', $e->getCode());
            }
        });
    }

    private function withFixture(\Closure $check): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        foreach (['users', 'purity_grades', 'inventory_items'] as $table) {
            $engine = $db->selectOne('select ENGINE as storage_engine from information_schema.tables where table_schema = database() and table_name = ?', [$table]);
            $this->assertSame('InnoDB', $engine?->storage_engine);
        }

        $email = Str::uuid().'@example.invalid';
        $db->beginTransaction();
        try {
            $user = User::factory()->create(['email' => $email, 'password' => Str::random(40)]);
            $check($user);
        } finally {
            $db->rollBack();
        }
        $this->assertFalse(User::query()->where('email', $email)->exists());
    }
}
