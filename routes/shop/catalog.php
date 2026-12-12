<?php

use App\Http\Controllers\Shop\CategoryController;
use App\Http\Controllers\Shop\ContactController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('perm:products.view')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/search', [ProductController::class, 'search'])->name('products.search');
    Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
    Route::get('/products/import-template', [ProductController::class, 'template'])->name('products.template');
    Route::get('/products/pdf', [ProductController::class, 'pdf'])->name('products.pdf');
    Route::get('/products/barcodes', [ProductController::class, 'barcodes'])->name('products.barcodes');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
});
Route::middleware('perm:products.add')->group(function () {
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::post('/units', [CategoryController::class, 'storeUnit'])->name('units.store');
});
Route::middleware('perm:products.edit')->group(function () {
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
});
Route::middleware('perm:products.delete')->group(function () {
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::delete('/units/{unit}', [CategoryController::class, 'destroyUnit'])->name('units.destroy');
});

Route::get('/stock', [StockController::class, 'index'])->name('stock.index')->middleware('perm:stock.view');
Route::get('/stock/history', [StockController::class, 'history'])->name('stock.history')->middleware('perm:stock.view');
Route::post('/stock/adjust', [StockController::class, 'adjust'])->name('stock.adjust')->middleware('perm:stock.edit');

Route::middleware('perm:contacts.view')->group(function () {
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::get('/contacts/search', [ContactController::class, 'search'])->name('contacts.search');
});
Route::get('/contacts/create', [ContactController::class, 'create'])->name('contacts.create')->middleware('perm:contacts.add');
Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store')->middleware('perm:contacts.add');
Route::get('/contacts/{contact}', [ContactController::class, 'show'])->name('contacts.show')->middleware('perm:contacts.view');
Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->name('contacts.edit')->middleware('perm:contacts.edit');
Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update')->middleware('perm:contacts.edit');
Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy')->middleware('perm:contacts.delete');
