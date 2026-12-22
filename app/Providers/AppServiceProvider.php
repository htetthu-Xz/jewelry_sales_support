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
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true && $user->is_active && in_array($user->internalRole(),['admin','manager','staff'],true));
        Gate::define('manage-internal', fn(User $user):bool=>$user->is_admin && $user->is_active && $user->internalRole()==='admin');
        Gate::define('manage-operations', fn(User $user):bool=>$user->is_admin && $user->is_active && in_array($user->internalRole(),['admin','manager'],true));
        Gate::define('access-customer', fn (User $user): bool => $user->is_admin === false);

        View::composer('app', function (\Illuminate\View\View $view): void {
            $data = $view->getData();
            if (($data['screen'] ?? null) === 'signin' || array_key_exists('shopName', $data)) {
                return;
            }

            $view->with('shopName', Gate::allows('access-admin') ? (app(ShopReceiptProfile::class)->current()['name'] ?? null) : null);
        });
    }
}
