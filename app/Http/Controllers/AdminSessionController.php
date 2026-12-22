<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function show(): View
    {
        return view('app', ['screen' => 'signin']);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();

        $key = 'admin-login:'.hash('sha256', Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput($request->only('email'))->with('login_error', 'throttled');
        }

        RateLimiter::hit($key, 60);

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => Gate::forUser($user)->allows('access-admin'))) {
            return back()->withInput($request->only('email'))->with('login_error', 'invalid');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $request->session()->put('internal.auth_version',(int)$request->user()->auth_version);
        return redirect()->route($request->user()->must_change_password?'admin.password.show':'dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
