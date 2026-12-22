<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureInternalSession
{
    public function handle(Request $request,Closure $next): Response
    {
        $user=$request->user();
        if($user?->is_admin){
            $version=$request->session()->get('internal.auth_version',0);
            if(!$user->is_active||(int)$version!==(int)$user->auth_version){
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return $request->expectsJson()?response()->json(['message'=>'Sign in again.'],401):redirect()->route('login');
            }
            if($user->must_change_password&&!$request->routeIs('admin.password.*')){
                return $request->expectsJson()?response()->json(['message'=>'Change your temporary password first.'],403):redirect()->route('admin.password.show');
            }
        }
        return $next($request);
    }
}
