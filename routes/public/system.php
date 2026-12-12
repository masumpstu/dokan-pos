<?php

use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// For hosts without cron: open this URL every minute with any external cron service.
Route::get('/cron/{token}', function (string $token) {
    abort_unless(hash_equals((string) Settings::platform('cron_token'), $token) && $token !== '', 404);
    @set_time_limit(55);
    Artisan::call('schedule:run');

    return response('ok '.now()->toDateTimeString());
})->name('cron.run');

Route::get('/manifest.webmanifest', function () {
    $shop = \App\Support\Tenant::shop();
    $name = Settings::platform('site_name');

    return response()->json([
        'name' => $name, 'short_name' => mb_substr($name, 0, 12), 'start_url' => '/dashboard', 'scope' => '/', 'display' => 'standalone',
        'background_color' => Settings::platform('color_bg', '#f6f4ef'), 'theme_color' => Settings::platform('color_primary', '#2563eb'), 'lang' => 'bn',
        'icons' => [['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable']],
        'shortcuts' => [['name' => 'বিক্রি', 'url' => '/sell'], ['name' => 'বাকির খাতা', 'url' => '/due-book']],
    ])->header('Content-Type', 'application/manifest+json');
})->name('manifest');
