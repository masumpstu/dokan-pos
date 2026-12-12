<?php

use App\Http\Controllers\Admin\AdminController as A;
use Illuminate\Support\Facades\Route;

Route::get('/', [A::class, 'dashboard'])->name('dashboard');
Route::get('/shops', [A::class, 'shops'])->name('shops.index');
Route::get('/shops/{shop}', [A::class, 'shop'])->name('shops.show');
Route::put('/shops/{shop}', [A::class, 'updateShop'])->name('shops.update');
Route::post('/shops/{shop}/enter', [A::class, 'enterShop'])->name('shops.enter');
Route::get('/plans', [A::class, 'plans'])->name('plans.index');
Route::post('/plans', [A::class, 'savePlan'])->name('plans.store');
Route::post('/plans/{plan}', [A::class, 'savePlan'])->name('plans.update');
Route::get('/payments', [A::class, 'payments'])->name('payments.index');
Route::post('/payments/{id}', [A::class, 'processPayment'])->name('payments.process');
Route::get('/settings', [A::class, 'settings'])->name('settings.index');
Route::post('/settings', [A::class, 'saveSettings'])->name('settings.save');
Route::post('/settings/clear-cache', [A::class, 'clearCache'])->name('settings.cache');
Route::get('/sms', [A::class, 'sms'])->name('sms.index');
Route::post('/sms', [A::class, 'saveSms'])->name('sms.save');
Route::get('/training', [A::class, 'training'])->name('training.index');
Route::post('/training', [A::class, 'saveTraining'])->name('training.save');
Route::get('/appearance', [A::class, 'appearance'])->name('appearance');
Route::post('/appearance', [A::class, 'saveAppearance'])->name('appearance.save');
Route::post('/appearance/reset', [A::class, 'resetAppearance'])->name('appearance.reset');
Route::get('/gateway', [A::class, 'gateway'])->name('gateway.index');
Route::post('/gateway', [A::class, 'saveGateway'])->name('gateway.save');
Route::post('/settings/migrate', [A::class, 'migrate'])->name('settings.migrate');
