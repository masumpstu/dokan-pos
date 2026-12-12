<?php

use App\Http\Controllers\Shop\InvoiceController;
use App\Http\Controllers\Shop\PosController;
use Illuminate\Support\Facades\Route;

Route::get('/sell', [PosController::class, 'sell'])->name('pos.index')->middleware('perm:sales.add');
Route::get('/quick-sell', [PosController::class, 'quick'])->name('quick-sell.create')->middleware('perm:sales.add');
Route::get('/buy', [PosController::class, 'buy'])->name('purchase.create')->middleware('perm:purchases.add');
Route::post('/invoices', [PosController::class, 'store'])->name('invoices.store');
Route::get('/invoices/{invoice}/edit', [PosController::class, 'edit'])->name('invoices.edit');
Route::put('/invoices/{invoice}', [PosController::class, 'update'])->name('invoices.update');

Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
Route::post('/invoices/{invoice}/sms', [InvoiceController::class, 'sms'])->name('invoices.sms');
Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
Route::get('/invoices/{invoice}/return', [InvoiceController::class, 'returnForm'])->name('invoices.return');
Route::post('/invoices/{invoice}/return', [InvoiceController::class, 'returnStore'])->name('invoices.return.store');
