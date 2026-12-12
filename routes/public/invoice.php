<?php

use App\Http\Controllers\Shop\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::get('/i/{invoice}', [InvoiceController::class, 'public'])->name('invoice.public')->middleware('signed')->withoutScopedBindings();
