<?php

use App\Http\Controllers\Shop\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:reports.view')->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{type}', [ReportController::class, 'show'])->name('reports.show');
});
