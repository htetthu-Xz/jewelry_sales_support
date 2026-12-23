<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('orders:expire-pickups', function () {
    $this->info(\App\Services\PickupOrderPolicy::expireDue().' expired pickup orders closed.');
})->purpose('Close unpaid pickup orders after the 24-hour deadline');
Schedule::command('orders:expire-pickups')->everyMinute()->withoutOverlapping();

Artisan::command('orders:notify-expired-quotes', function () {
    $this->info(app(\App\Services\QuoteExpiryNotifications::class)->queueDue().' quote expiry notifications queued.');
})->purpose('Notify customers once when their latest quote expires');
Schedule::command('orders:notify-expired-quotes')->everyMinute()->withoutOverlapping();
