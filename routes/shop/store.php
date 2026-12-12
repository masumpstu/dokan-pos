<?php

use App\Http\Controllers\Shop\StoreManageController as M;
use App\Models\OnlineOrder;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Route;

Route::model('order', OnlineOrder::class);
Route::model('promo', PromoCode::class);

Route::prefix('online-shop')->name('store.')->middleware('perm:online_shop.view')->group(function () {
    Route::get('/', [M::class, 'index'])->name('manage');
    Route::get('/settings', [M::class, 'settings'])->name('settings');
    Route::post('/settings', [M::class, 'saveSettings'])->name('settings.save')->middleware('perm:online_shop.edit');
    Route::get('/products', [M::class, 'products'])->name('products');
    Route::post('/products/bulk', [M::class, 'bulkProducts'])->name('products.bulk')->middleware('perm:online_shop.edit');
    Route::post('/products/{product}/toggle', [M::class, 'toggleProduct'])->name('products.toggle')->middleware('perm:online_shop.edit');
    Route::get('/orders', [M::class, 'orders'])->name('orders');
    Route::get('/orders/{order}', [M::class, 'showOrder'])->name('orders.show');
    Route::put('/orders/{order}', [M::class, 'updateOrder'])->name('orders.update')->middleware('perm:online_shop.edit');
    Route::post('/orders/{order}/courier', [M::class, 'sendCourier'])->name('orders.courier')->middleware('perm:online_shop.edit');
    Route::get('/fraud-check', [M::class, 'fraud'])->name('fraud');
    Route::get('/promo-codes', [M::class, 'promos'])->name('promos');
    Route::post('/promo-codes', [M::class, 'savePromo'])->name('promos.store')->middleware('perm:online_shop.add');
    Route::post('/promo-codes/{promo}/toggle', [M::class, 'togglePromo'])->name('promos.toggle')->middleware('perm:online_shop.edit');
    Route::delete('/promo-codes/{promo}', [M::class, 'deletePromo'])->name('promos.destroy')->middleware('perm:online_shop.delete');
});
