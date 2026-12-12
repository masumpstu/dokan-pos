<?php

use App\Http\Controllers\StorefrontController as S;
use App\Http\Middleware\ResolveStore;
use Illuminate\Support\Facades\Route;

$storeRoutes = function () {
    Route::get('/', [S::class, 'home'])->name('home');
    Route::get('/product/{id}', [S::class, 'product'])->name('product')->whereNumber('id');
    Route::get('/cart', [S::class, 'cart'])->name('cart');
    Route::post('/cart/data', [S::class, 'cartData'])->name('cart.data');
    Route::post('/promo', [S::class, 'promo'])->name('promo')->middleware('throttle:20,1');
    Route::post('/checkout', [S::class, 'checkout'])->name('checkout')->middleware('throttle:10,1');
    Route::get('/order/{number}', [S::class, 'order'])->name('order');
    Route::get('/track', [S::class, 'track'])->name('track');
    Route::get('/page/{slug}', [S::class, 'page'])->name('page');
};

// Path based: https://app.com/s/my-shop
Route::prefix('s/{store}')->name('storefront.')->middleware(ResolveStore::class)->group($storeRoutes);

// Subdomain: https://my-shop.STORE_ROOT_DOMAIN   and custom domains pointed at this server (STORE_CUSTOM_DOMAINS=true)
$appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
if ($root = env('STORE_ROOT_DOMAIN')) {
    Route::domain('{storehost}')->where(['storehost' => '(?!www\.)[a-z0-9-]+\.'.preg_quote($root, '#')])
        ->name('storedomain.')->middleware(ResolveStore::class)->group($storeRoutes);
}
if (filter_var(env('STORE_CUSTOM_DOMAINS', false), FILTER_VALIDATE_BOOL)) {
    $exclude = array_filter([$appHost, 'www.'.$appHost, $root, $root ? 'www.'.$root : null]);
    Route::domain('{storehost}')->where(['storehost' => '(?!('.implode('|', array_map(fn ($h) => preg_quote($h, '#'), $exclude)).')$)[a-z0-9.-]+'])
        ->name('customdomain.')->middleware(ResolveStore::class)->group($storeRoutes);
}
