<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function show(): View
    {
        return view('app', ['screen' => 'signin']);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ]);

        $key = 'admin-login:'.hash('sha256', Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withInput($request->only('email'))->with('login_error', 'throttled');
        }

        RateLimiter::hit($key, 60);

        if (! Auth::attempt($credentials + ['is_admin' => true])) {
            return back()->withInput($request->only('email'))->with('login_error', 'invalid');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function dashboard(Request $request): View
    {
        abort_unless($request->user()->is_admin, 403);

        return view('app', ['screen' => 'dashboard']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
