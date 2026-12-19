<?php

namespace App\Providers;

use App\Models\User;
use App\Services\ShopReceiptProfile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);

        View::composer('app', function (\Illuminate\View\View $view): void {
            $data = $view->getData();
            if (($data['screen'] ?? null) === 'signin' || array_key_exists('shopName', $data)) {
                return;
            }

            $view->with('shopName', Gate::allows('access-admin') ? (app(ShopReceiptProfile::class)->current()['name'] ?? null) : null);
        });
    }
}
