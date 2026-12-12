<?php

use App\Http\Controllers\Shop\SettingsController as S;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:settings.view')->group(function () {
    Route::get('/settings', [S::class, 'index'])->name('settings.index');
    Route::get('/settings/printer', [S::class, 'printer'])->name('settings.printer');
    Route::get('/settings/appearance', [S::class, 'appearance'])->name('settings.appearance');
    Route::middleware('perm:settings.edit')->group(function () {
        Route::post('/settings', [S::class, 'save'])->name('settings.save');
        Route::post('/settings/printer', [S::class, 'savePrinter'])->name('settings.printer.save');
        Route::post('/settings/appearance', [S::class, 'saveAppearance'])->name('settings.appearance.save');
        Route::post('/settings/appearance/reset', [S::class, 'resetAppearance'])->name('settings.appearance.reset');
    });
    Route::get('/billing', [S::class, 'billing'])->name('billing.index');
    Route::post('/billing', [S::class, 'renew'])->name('billing.renew');
});
Route::get('/training', [S::class, 'training'])->name('training.index');
