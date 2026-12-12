<?php

use App\Http\Controllers\Shop\ExpiryController;
use App\Http\Controllers\Shop\NotificationController;
use App\Http\Controllers\Shop\RecycleBinController;
use App\Http\Controllers\Shop\SmsController;
use App\Http\Controllers\Shop\TopupController;
use App\Models\ShopNotification;
use App\Models\SmsTemplate;
use Illuminate\Support\Facades\Route;

Route::model('notification', ShopNotification::class);
Route::model('template', SmsTemplate::class);

Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read');

Route::middleware('perm:sms.view')->group(function () {
    Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
    Route::post('/sms/send', [SmsController::class, 'send'])->name('sms.send')->middleware('perm:sms.add');
    Route::post('/sms/templates', [SmsController::class, 'saveTemplate'])->name('sms.templates.store')->middleware('perm:sms.add');
    Route::delete('/sms/templates/{template}', [SmsController::class, 'deleteTemplate'])->name('sms.templates.destroy')->middleware('perm:sms.add');
});

Route::get('/topup', [TopupController::class, 'index'])->name('topup.index')->middleware('perm:topup.view');
Route::post('/topup', [TopupController::class, 'store'])->name('topup.store')->middleware('perm:topup.add');

Route::middleware('perm:recycle_bin.view')->group(function () {
    Route::get('/recycle-bin', [RecycleBinController::class, 'index'])->name('recycle.index');
    Route::post('/recycle-bin/{tab}/{id}/restore', [RecycleBinController::class, 'restore'])->name('recycle.restore')->middleware('perm:recycle_bin.edit');
    Route::delete('/recycle-bin/{tab}/{id}', [RecycleBinController::class, 'destroy'])->name('recycle.destroy');
});

Route::middleware('perm:products.view')->group(function () {
    Route::get('/expiry', [ExpiryController::class, 'index'])->name('expiry.index');
    Route::get('/warranty', [ExpiryController::class, 'warranty'])->name('warranty.index');
});
