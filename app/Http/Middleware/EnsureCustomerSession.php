<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCustomerSession
{
    public const VERSION_KEY = 'customer.auth_version';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Legacy customer sessions predate the version field and started at zero.
        // Internal accounts retain their separate internal-session policy.
        if ($user && ! $user->is_admin && (int) $request->session()->get(self::VERSION_KEY, 0) !== (int) $user->auth_version) {
            $locale = $request->session()->get('customer.locale', 'en');
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('customer.locale', $locale);

            return $request->expectsJson()
                ? response()->json(['message' => $locale === 'my' ? 'စကားဝှက် ပြောင်းလဲထားသဖြင့် အကောင့်ပြန်ဝင်ပါ။' : 'Your password changed. Sign in again.'], 401)
                : redirect()->route('customer.login')->with('customer_notice', 'session_expired');
        }

        return $next($request);
    }
}
