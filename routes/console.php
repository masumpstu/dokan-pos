<?php

use App\Models\Shop;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Schedule;

// cPanel Cron (every minute): php /home/USER/dokan-pos/artisan schedule:run
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::call(function () {
    foreach (Shop::where('status', 'active')->cursor() as $shop) {
        app(NotificationService::class)->scan($shop);
    }
})->dailyAt('08:00')->name('shop-notifications')->withoutOverlapping();
