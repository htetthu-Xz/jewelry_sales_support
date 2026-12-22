<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    public function test_guests_redirect_to_admin_sign_in_and_customer_registration_is_separate(): void
    {
        $this->get('/')->assertOk()->assertViewIs('storefront');
        $this->get('/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertViewHas('screen', 'signin');
        $this->get('/register')->assertOk()->assertViewIs('customer-access');
        $this->post('/register')->assertSessionHasErrors(['name', 'email', 'password']);
        $this->get('/logout')->assertMethodNotAllowed();
        $this->post('/logout')->assertRedirect('/admin/login');
    }

    public function test_invalid_login_input_redirects_without_flashing_password(): void
    {
        $this->from('/admin/login')->post('/admin/login', ['email' => 'invalid-email', 'password' => Str::random(40)])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    public function test_non_admin_cannot_sign_in_or_access_the_dashboard(): void
    {
        $this->withSyntheticUser(false, function (User $user, #[\SensitiveParameter] string $password): void {
            $this->from('/admin/login')->post('/admin/login', ['email' => $user->email, 'password' => $password])
                ->assertRedirect('/admin/login')
                ->assertSessionHas('login_error', 'invalid')
                ->assertSessionHas('_old_input.email', $user->email)
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();

            $this->actingAs($user)->get('/dashboard')->assertForbidden();
        });
    }

    public function test_admin_login_throttles_wrong_credentials_then_rotates_the_session_and_opens_the_dashboard(): void
    {
        $this->withSyntheticUser(true, function (User $user, #[\SensitiveParameter] string $password): void {
            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->from('/admin/login')->post('/admin/login', ['email' => $user->email, 'password' => Str::random(40)])
                    ->assertRedirect('/admin/login')
                    ->assertSessionHas('login_error', 'invalid')
                    ->assertSessionMissing('_old_input.password');
            }

            $credentials = ['email' => $user->email, 'password' => $password];
            $this->post('/admin/login', $credentials)->assertSessionHas('login_error', 'throttled');
            $this->assertGuest();
            $this->travel(61)->seconds();

            $this->withSession(['_token' => Str::random(40)]);
            $previousId = session()->getId();
            $this->post('/admin/login', $credentials)->assertRedirect('/dashboard');
            $this->assertNotSame($previousId, session()->getId());
            $this->assertAuthenticatedAs($user);
            $this->get('/dashboard')->assertOk()->assertViewHas('screen', 'dashboard');
        });
    }

    public function test_revoked_admin_is_denied_on_the_next_request_and_can_sign_out(): void
    {
        $this->withSyntheticUser(true, function (User $user, #[\SensitiveParameter] string $password): void {
            $this->post('/admin/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertOk();

            // Change the database row while the existing session still identifies this user.
            User::query()->whereKey($user->getKey())->update(['is_admin' => false]);
            Auth::forgetGuards();
            $this->get('/dashboard')->assertForbidden();

            $previousId = session()->getId();
            $previousToken = session()->token();
            Auth::forgetGuards();
            $this->post('/logout')->assertRedirect('/admin/login');
            $this->assertNotSame($previousId, session()->getId());
            $this->assertNotSame($previousToken, session()->token());
            $this->assertGuest();
            $this->get('/dashboard')->assertRedirect('/admin/login');
        });
    }

    public function test_admin_flag_defaults_to_false_and_cannot_be_mass_assigned(): void
    {
        $this->withSyntheticUser(false, function (User $user): void {
            $user->refresh();
            $this->assertFalse($user->is_admin);
            $this->assertFalse($user->isFillable('is_admin'));
            $user->fill(['is_admin' => true]);
            $this->assertFalse($user->is_admin);
            $this->assertFalse($user->isDirty('is_admin'));
        });
    }

    private function withSyntheticUser(bool $admin, Closure $check): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        $table = $db->selectOne('select ENGINE as storage_engine from information_schema.tables where table_schema = database() and table_name = ?', ['users']);
        $this->assertSame('InnoDB', $table?->storage_engine);
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));

        $email = Str::uuid().'@example.invalid';
        $db->beginTransaction();

        try {
            $password = Str::random(40);
            $user = User::factory()->create([
                'email' => $email,
                'password' => $password,
            ]);

            if ($admin) {
                $user->forceFill(['is_admin' => true])->save();
            }

            $check($user, $password);
        } finally {
            $db->rollBack();
        }

        $this->assertFalse(User::query()->where('email', $email)->exists());
    }
}
