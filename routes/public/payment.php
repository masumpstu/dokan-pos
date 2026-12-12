<?php

use App\Http\Controllers\PaymentController;
use App\Models\Topup;
use Illuminate\Support\Facades\Route;

Route::model('topup', Topup::class);
Route::middleware(['auth', 'shop'])->get('/payment/pay/{topup}', [PaymentController::class, 'pay'])->name('payment.pay');
Route::get('/payment/order/{orderId}', [PaymentController::class, 'order'])->name('payment.order')->whereNumber('orderId');
Route::get('/payment/return/{reference}', [PaymentController::class, 'return'])->name('payment.return');
Route::post('/payment/webhook/{reference}', [PaymentController::class, 'webhook'])->name('payment.webhook')->middleware('throttle:60,1');
