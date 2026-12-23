<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['internal.session'=>\App\Http\Middleware\EnsureInternalSession::class]);
        $middleware->web(append: [\App\Http\Middleware\EnsureCustomerSession::class]);
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->routeIs('customer.*', 'verification.*')
            ? route('customer.login') : route('login'));

        $middleware->redirectUsersTo(fn (Request $request): string => $request->user()?->is_admin
            ? route('dashboard') : route('storefront'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
