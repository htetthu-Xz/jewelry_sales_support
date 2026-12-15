<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_redirect_and_registration_is_unavailable(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('data-screen="signin"', false);
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/logout')->assertMethodNotAllowed();
    }

    public function test_admin_session_lifecycle_and_non_admin_denial(): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        $db->beginTransaction();

        try {
            $password = Str::random(40);
            $staff = User::factory()->create(['password' => $password]);
            $admin = User::factory()->create(['password' => $password]);
            $admin->forceFill(['is_admin' => true])->save();

            $this->from('/login')->post('/login', ['email' => $staff->email, 'password' => $password])
                ->assertRedirect('/login')
                ->assertSessionHas('login_error', 'invalid')
                ->assertSessionHas('_old_input.email', $staff->email)
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->post('/login', ['email' => $admin->email, 'password' => Str::random(40)])
                    ->assertSessionHas('login_error', 'invalid');
            }
            $credentials = ['email' => $admin->email, 'password' => $password];
            $this->post('/login', $credentials)->assertSessionHas('login_error', 'throttled');
            $this->travel(61)->seconds();

            $this->withSession(['_token' => Str::random(40)]);
            $previousId = session()->getId();
            $this->post('/login', $credentials)->assertRedirect('/dashboard');
            $this->assertNotSame($previousId, session()->getId());
            $this->assertAuthenticatedAs($admin);
            $this->get('/dashboard')->assertOk()->assertSee('data-screen="dashboard"', false);

            $id = session()->getId();
            $token = session()->token();
            $this->post('/logout')->assertRedirect('/login');
            $this->assertNotSame($id, session()->getId());
            $this->assertNotSame($token, session()->token());
            $this->assertGuest();
            $this->get('/dashboard')->assertRedirect('/login');
            $this->actingAs($staff)->get('/dashboard')->assertForbidden();
        } finally {
            $db->rollBack();
        }
    }
}
