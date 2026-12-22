<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CreateAdminCommandTest extends TestCase
{
    public function test_command_creates_an_active_admin_with_a_hashed_password_and_allows_login(): void
    {
        $this->withLocalTransaction(function (): void {
            $email = 'qa-admin-'.Str::random(12).'@example.invalid';
            $password = 'QA-Admin-'.Str::random(16).'!';

            $this->artisan('admin:create')
                ->expectsQuestion('Full name', ' QA CLI Admin ')
                ->expectsQuestion('Email address', ' '.strtoupper($email).' ')
                ->expectsQuestion('Password (at least 8 characters)', $password)
                ->expectsQuestion('Confirm password', $password)
                ->expectsOutput('Admin account created. Sign in at /admin/login.')
                ->assertSuccessful();

            $admin = User::where('email', strtolower($email))->sole();
            $this->assertSame('QA CLI Admin', $admin->name);
            $this->assertTrue($admin->is_admin);
            $this->assertTrue($admin->is_active);
            $this->assertSame('admin', $admin->internalRole());
            $this->assertFalse($admin->must_change_password);
            $this->assertSame(0, $admin->auth_version);
            $this->assertNotSame($password, $admin->password);
            $this->assertTrue(Hash::check($password, $admin->password));
            $this->assertDatabaseHas('internal_account_events', [
                'user_id' => $admin->id, 'actor_id' => $admin->id, 'action' => 'created_cli',
            ]);
            $this->post('/admin/login', ['email' => strtolower($email), 'password' => $password])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($admin);
            $this->get('/admin/team')->assertOk();
        });
    }

    public function test_command_rejects_duplicates_invalid_input_and_unconfirmed_passwords(): void
    {
        $this->withLocalTransaction(function (): void {
            $existing = User::factory()->create();
            $originalHash = $existing->password;

            $this->artisan('admin:create')
                ->expectsQuestion('Full name', 'Duplicate')
                ->expectsQuestion('Email address', strtoupper($existing->email))
                ->assertFailed();
            $this->assertFalse($existing->fresh()->is_admin);
            $this->assertSame($originalHash, $existing->fresh()->password);

            $this->artisan('admin:create')
                ->expectsQuestion('Full name', '')
                ->expectsQuestion('Email address', 'invalid-email')
                ->assertFailed();

            $email = 'qa-admin-'.Str::random(12).'@example.invalid';
            foreach (['short', str_repeat('a', 73)] as $password) {
                $this->artisan('admin:create')
                    ->expectsQuestion('Full name', 'QA Invalid Admin')
                    ->expectsQuestion('Email address', $email)
                    ->expectsQuestion('Password (at least 8 characters)', $password)
                    ->assertFailed();
            }

            $this->artisan('admin:create')
                ->expectsQuestion('Full name', 'QA Invalid Admin')
                ->expectsQuestion('Email address', $email)
                ->expectsQuestion('Password (at least 8 characters)', 'QA-password-123!')
                ->expectsQuestion('Confirm password', 'Different-456!')
                ->expectsOutput('Passwords do not match.')
                ->assertFailed();

            $this->artisan('admin:create', ['--no-interaction' => true])
                ->expectsOutput('Run this command interactively to enter the password securely.')
                ->assertFailed();

            $this->assertDatabaseMissing('users', ['email' => $email]);
        });
    }

    private function withLocalTransaction(\Closure $test): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as name')->name);
        foreach (['users', 'internal_account_events'] as $table) {
            $this->assertSame('InnoDB', $db->selectOne('select ENGINE as engine from information_schema.tables where table_schema=database() and table_name=?', [$table])->engine);
        }
        $db->beginTransaction();
        try {
            $test();
        } finally {
            $db->rollBack();
        }
    }
}
