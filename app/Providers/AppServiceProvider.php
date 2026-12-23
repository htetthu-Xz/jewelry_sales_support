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
        // Laravel's default dev worker only consumes the default queue.
        if ($this->app->runningInConsole()) {
            \Illuminate\Foundation\DevCommands::artisan(
                'queue:listen database --queue=customer-notifications,customer-verification,default --tries=3 --timeout=45 --sleep=1',
                'queue'
            );
            // Expiry notifications must be generated even when nobody visits My Orders.
            \Illuminate\Foundation\DevCommands::artisan('schedule:work', 'scheduler');
        }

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
