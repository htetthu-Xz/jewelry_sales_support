<?php

namespace Tests\Feature;

use App\Jobs\SendCustomerVerificationEmail;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerAccessTest extends TestCase
{
    public function test_customer_and_admin_access_have_separate_entry_points(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('customer-access')->assertViewHas('screen', 'login');
        $this->get('/register?lang=my')->assertOk()->assertSee('<html lang="my">', false);
        $this->get('/admin/login')->assertOk()->assertViewHas('screen', 'signin');
        $this->get('/account')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/admin/login');
        $this->get('/customer/logout')->assertMethodNotAllowed();
    }

    public function test_storefront_language_persists_across_customer_pages(): void
    {
        $this->get('/?lang=my')->assertOk()->assertSee('<html lang="my">', false)->assertSessionHas('customer.locale', 'my');
        $this->get('/collections')->assertOk()->assertSee('<html lang="my">', false);
        $this->get('/login')->assertOk()->assertSee('<html lang="my">', false);
        $this->get('/register?lang=en')->assertOk()->assertSessionHas('customer.locale', 'en');
        $this->get('/nine-gems?lang=invalid')->assertOk()->assertSee('<html lang="en">', false)->assertSessionHas('customer.locale', 'en');
    }

    public function test_registration_is_non_admin_and_verification_redirects_home_with_one_confirmation(): void
    {
        $this->withLocalTransaction(function (string $email): void {
            Bus::fake([SendCustomerVerificationEmail::class]);

            $this->withSession(['customer.order_selection' => ['JSS-FA0000000001'], 'url.intended' => '/dashboard']);
            $password = Str::random(40);
            $this->from('/register')->post('/register', [
                'name' => 'Synthetic Customer',
                'email' => strtoupper($email),
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ])->assertRedirect('/account')
                ->assertSessionHas('customer.order_selection', ['JSS-FA0000000001'])
                ->assertSessionMissing('url.intended')
                ->assertSessionHas('customer_notice', 'verification_queued');

            $customer = User::query()->where('email', $email)->firstOrFail();
            $this->assertAuthenticatedAs($customer);
            $this->assertFalse($customer->is_admin);
            $this->assertFalse($customer->hasVerifiedEmail());
            $this->assertNotSame($password, $customer->password);
            Bus::assertDispatched(SendCustomerVerificationEmail::class, fn (SendCustomerVerificationEmail $job): bool => $job->customerId === $customer->id && $job->emailFingerprint === hash('sha256', $email));
            $this->get('/dashboard')->assertForbidden();

            $parameters = ['id' => $customer->id, 'hash' => sha1($email)];
            $url = (new VerifyEmail)->toMail($customer)->actionUrl;
            $this->get(route('verification.verify', $parameters))->assertForbidden();
            $this->post('/customer/logout')->assertRedirect('/login');
            $this->get($url)->assertRedirect('/login');
            $this->post('/login', compact('email', 'password'))->assertRedirect($url);
            $this->get($url)->assertRedirect('/')->assertSessionHas('customer_email_verified', true);
            $this->assertTrue($customer->fresh()->hasVerifiedEmail());
            $this->get('/')->assertOk()->assertSee('Your email is verified.')
                ->assertDontSee('Signed in successfully.')->assertDontSee('Admin sign in');
            $this->get('/')->assertOk()->assertDontSee('Your email is verified.');
            $this->get('/account')->assertOk()->assertViewIs('customer-profile')
                ->assertSee('Email verified')->assertSee('Change password')->assertSee('Sign out')
                ->assertDontSee('Change email');
            $this->patch('/account/email', ['email' => 'changed-'.$email])->assertNotFound();
            $this->assertSame($email, $customer->fresh()->email);
            $this->post('/email/verification-notification')->assertRedirect('/account');
            Bus::assertDispatchedTimes(SendCustomerVerificationEmail::class, 1);
        });
    }

    public function test_real_database_queue_sends_current_verification_only_after_worker_runs(): void
    {
        $this->withLocalTransaction(function (string $email): void {
            $db = DB::connection();
            $engine = $db->selectOne("select ENGINE as engine from information_schema.tables where table_schema = database() and table_name = 'jobs'");
            $this->assertSame('InnoDB', $engine?->engine);

            $queue = 'verification-test-'.Str::uuid();
            config()->set([
                'queue.default' => 'database',
                'queue.connections.database.connection' => $db->getName(),
                'queue.connections.database.table' => 'jobs',
                'queue.failed.driver' => 'null',
                'queue.customer_verification_queue' => $queue,
                'mail.default' => 'array',
            ]);
            $transport = Mail::mailer()->getSymfonyTransport();
            $password = Str::random(40);
            $this->post('/register', ['name' => 'Queued Customer', 'email' => $email, 'password' => $password])
                ->assertRedirect('/account')
                ->assertSessionHas('customer_notice', 'verification_queued');
            $this->assertCount(0, $transport->messages());
            $this->assertSame(1, $db->table('jobs')->where('queue', $queue)->count());

            $newEmail = 'changed-'.$email;
            $customer = User::query()->where('email', $email)->firstOrFail();
            $customer->forceFill(['email' => $newEmail])->save();
            $this->actingAs($customer);
            $this->post('/email/verification-notification')->assertRedirect('/account');
            $this->assertSame(2, $db->table('jobs')->where('queue', $queue)->count());

            $options = ['connection' => 'database', '--queue' => $queue, '--once' => true];
            $this->assertSame(0, Artisan::call('queue:work', $options));
            $this->assertCount(0, $transport->messages());
            $this->assertSame(1, $db->table('jobs')->where('queue', $queue)->count());

            $this->assertSame(0, Artisan::call('queue:work', $options));
            $this->assertSame(0, $db->table('jobs')->where('queue', $queue)->count());
            $this->assertCount(1, $transport->messages());
            $message = $transport->messages()->first()->getOriginalMessage();
            $this->assertSame($newEmail, $message->getTo()[0]->getAddress());
            $html = $message->getHtmlBody();
            $this->assertSame(1, preg_match('~href="([^"]+/email/verify/[^"]+)"~', $html, $matches));
            $this->get(html_entity_decode($matches[1]))->assertRedirect('/');
            $this->assertTrue(User::query()->where('email', $newEmail)->firstOrFail()->hasVerifiedEmail());
        });
    }

    public function test_customer_can_change_password_only_with_current_password_and_confirmation(): void
    {
        $this->withLocalTransaction(function (string $email): void {
            $old = Str::random(30);
            $new = Str::random(30);
            $customer = User::factory()->create(['email' => $email, 'password' => $old]);
            $customer->refresh();
            $this->actingAs($customer);
            $before = $customer->password;

            $this->from('/account')->patch('/account/password', [
                'current_password' => 'incorrect', 'password' => $new, 'password_confirmation' => $new,
            ])->assertRedirect('/account')->assertSessionHasErrors('current_password')
                ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password')
                ->assertSessionMissing('_old_input.password_confirmation');
            $this->assertSame($before, $customer->fresh()->password);

            $this->from('/account')->patch('/account/password', [
                'current_password' => $old, 'password' => $new, 'password_confirmation' => 'not-a-match',
            ])->assertRedirect('/account')->assertSessionHasErrors('password');
            $this->assertSame($before, $customer->fresh()->password);

            $this->patch('/account/password', [
                'current_password' => $old, 'password' => $new, 'password_confirmation' => $new,
            ])->assertRedirect('/account')->assertSessionHas('customer_password_updated', true);
            $this->assertTrue($customer->fresh()->hasVerifiedEmail());
            $this->assertSame($email, $customer->fresh()->email);
            $this->get('/account')->assertOk()->assertSee('Your password was updated.');
            $this->post('/customer/logout')->assertRedirect('/login');
            $this->assertGuest();
            $this->from('/login')->post('/login', ['email' => $email, 'password' => $old])->assertRedirect('/login')
                ->assertSessionHas('customer_notice', 'invalid');
            $this->withSession(['url.intended' => route('dashboard')])
                ->post('/login', ['email' => $email, 'password' => $new])
                ->assertRedirect('/')->assertSessionHas('customer_signed_in', true);
            $this->assertAuthenticatedAs($customer);
            $this->get('/')->assertOk()->assertSee('Signed in successfully.');
            $this->get('/')->assertOk()->assertDontSee('Signed in successfully.');
            $this->get('/login')->assertRedirect('/');
            $this->get('/account')->assertOk()->assertViewIs('customer-profile');
        });
    }

    public function test_admin_credentials_are_rejected_on_customer_login(): void
    {
        $this->withLocalTransaction(function (string $email): void {
            $password = Str::random(40);
            $admin = User::factory()->create(['email' => $email, 'password' => $password]);
            $admin->forceFill(['is_admin' => true])->save();
            $this->from('/login')->post('/login', compact('email', 'password'))
                ->assertRedirect('/login')
                ->assertSessionHas('customer_notice', 'invalid')
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();
            $this->actingAs($admin)->get('/account')->assertForbidden();
            $this->patch('/account/password')->assertForbidden();
        });
    }

    public function test_registration_validation_does_not_flash_password(): void
    {
        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'tooShort',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email'])
            ->assertSessionMissing('_old_input.password');
        $this->assertGuest();
    }

    private function withLocalTransaction(callable $check): void
    {
        $db = DB::connection();
        $this->assertSame('mysql', $db->getDriverName());
        $this->assertSame('127.0.0.1', $db->getConfig('host'));
        $this->assertSame(3306, (int) $db->getConfig('port'));
        $this->assertSame('jewelry_sales', $db->selectOne('select database() as db')->db);
        $engine = $db->selectOne("select ENGINE as engine from information_schema.tables where table_schema = database() and table_name = 'users'");
        $this->assertSame('InnoDB', $engine?->engine);
        $email = Str::uuid().'@example.invalid';
        $db->beginTransaction();

        try {
            $check($email);
        } finally {
            $db->rollBack();
        }

        $this->assertFalse(User::query()->whereIn('email', [$email, 'changed-'.$email])->exists());
    }
}
