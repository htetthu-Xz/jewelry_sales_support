<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Jobs\SendCustomerVerificationEmail;
use App\Models\User;
use App\Services\ShopReceiptProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CustomerAccessController extends Controller
{
    public function login(Request $request): View
    {
        return $this->screen($request, 'login');
    }

    public function register(Request $request): View
    {
        return $this->screen($request, 'register');
    }

    public function authenticate(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $credentials['email'] = Str::lower($credentials['email']);
        $key = 'customer-login:'.hash('sha256', $credentials['email'].'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput($request->only('email'))->with('customer_notice', 'throttled');
        }

        RateLimiter::hit($key, 60);

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->is_admin === false)) {
            return back()->withInput($request->only('email'))->with('customer_notice', 'invalid');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $intended = $request->session()->pull('url.intended');
        $verificationPath = '/email/verify/'.$request->user()->getKey().'/';
        $prefix = $request->getSchemeAndHttpHost().$verificationPath;

        if (is_string($intended) && Str::startsWith($intended, $prefix)) {
            $candidate = Request::create($intended);
            if ($candidate->getPathInfo() === $verificationPath.sha1($request->user()->getEmailForVerification())
                && $candidate->hasValidSignature()) {
                return redirect()->to($intended);
            }
        }

        if (is_string($intended) && Str::startsWith($intended, $request->getSchemeAndHttpHost().'/account/orders')) {
            $path = Request::create($intended)->getPathInfo();
            if ($path === '/account/orders') {
                return redirect()->route('customer.orders.history');
            }
            if (preg_match('~^/account/orders/([0-9A-HJKMNP-TV-Z]{26})$~iD', $path, $matches)) {
                return redirect()->route('customer.orders.history.show', ['reference' => $matches[1]]);
            }
        }

        return redirect()->to($this->destination($request, 'storefront'))->with('customer_signed_in', true);
    }

    public function create(Request $request): RedirectResponse
    {
        $this->normalizeEmail($request);
        $values = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ]);

        try {
            $customer = User::query()->create($values);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email is already in use.']);
        }

        Auth::login($customer->refresh());
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return redirect()->route('customer.account')->with('customer_notice', $this->queueVerification($customer));
    }

    public function account(Request $request): View
    {
        return $this->screen($request, 'account');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $alreadyVerified = $request->user()->hasVerifiedEmail();
        $request->fulfill();
        if (! $alreadyVerified && $request->user()->hasVerifiedEmail()) {
            \App\Services\CustomerInbox::enqueue($request->user(), \App\Services\CustomerInbox::EMAIL_VERIFIED);
        }

        return redirect()->route('storefront')->with('customer_email_verified', true);
    }

    public function resend(Request $request): RedirectResponse
    {
        $customer = $request->user();

        return redirect()->route('customer.account')->with('customer_notice', $customer->hasVerifiedEmail()
            ? 'verified' : $this->queueVerification($customer));
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [...$this->passwordRules(), 'confirmed', 'different:current_password'],
        ]);

        $request->user()->forceFill([
            'password' => $values['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate(true);

        return redirect()->route('customer.account')->with('customer_password_updated', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        $locale = $request->session()->get('customer.locale', 'en');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('customer.locale', $locale);

        return redirect()->route('customer.login');
    }

    private function screen(Request $request, string $screen): View
    {
        if (in_array($request->query('lang'), ['en', 'my'], true)) {
            $request->session()->put('customer.locale', $request->query('lang'));
        }

        $selection = $request->session()->get('customer.order_selection', []);
        $canResume = is_array($selection) && count($selection) > 0 && Route::has('customer.orders.review');
        $my = $request->session()->get('customer.locale') === 'my';
        app()->setLocale($my ? 'my' : 'en');

        return view($screen === 'account' ? 'customer-profile' : 'customer-access', [
            'screen' => $screen,
            'my' => $my,
            'shopName' => app(ShopReceiptProfile::class)->current()['name'] ?? 'Shwe Nadi Gold & Jewellery',
            'canResume' => $canResume,
            'selectionCount' => is_array($selection) ? count($selection) : 0,
            'backUrl' => $canResume ? route('customer.orders.review') : route('storefront.collections'),
            'customer' => $request->user(),
        ]);
    }

    private function destination(Request $request, string $fallbackRoute): string
    {
        if ($request->session()->get('customer.order_selection') && Route::has('customer.orders.review')) {
            return route('customer.orders.review');
        }

        return route($fallbackRoute);
    }

    private function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:8', 'max:72', function ($attribute, $value, $fail): void {
            if (strlen($value) > 72) {
                $fail('The password is too long.');
            }
        }];
    }

    private function normalizeEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }
    }

    private function queueVerification(User $customer): string
    {
        try {
            Bus::dispatch(new SendCustomerVerificationEmail(
                $customer->getKey(),
                hash('sha256', $customer->getEmailForVerification()),
            ));

            return 'verification_queued';
        } catch (Throwable $error) {
            report($error);

            return 'verification_failed';
        }
    }
}
