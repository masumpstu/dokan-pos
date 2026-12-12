<?php

use App\Http\Controllers\Shop\CashboxController;
use App\Http\Controllers\Shop\DueBookController;
use App\Http\Controllers\Shop\ExpenseController;
use App\Http\Controllers\Shop\LedgerController;
use Illuminate\Support\Facades\Route;

Route::get('/ledger/sales', [LedgerController::class, 'sales'])->name('ledger.sales')->middleware('perm:sales.view');
Route::get('/ledger/purchases', [LedgerController::class, 'purchases'])->name('ledger.purchases')->middleware('perm:purchases.view');

foreach (['expenses' => 'expenses', 'incomes' => 'incomes'] as $path => $perm) {
    Route::get("/$path", [ExpenseController::class, 'index'])->name("$path.index")->middleware("perm:$perm.view");
    Route::post("/$path", [ExpenseController::class, 'store'])->name("$path.store")->middleware("perm:$perm.add");
    Route::put("/$path/{expense}", [ExpenseController::class, 'update'])->name("$path.update")->middleware("perm:$perm.edit");
    Route::delete("/$path/{expense}", [ExpenseController::class, 'destroy'])->name("$path.destroy")->middleware("perm:$perm.delete");
}
Route::post('/salary/{contact}', [ExpenseController::class, 'salary'])->name('expenses.salary')->middleware('perm:expenses.add');

Route::middleware('perm:duebook.view')->group(function () {
    Route::get('/due-book', [DueBookController::class, 'index'])->name('duebook.index');
    Route::get('/due-book/contact/{contact}', [DueBookController::class, 'contact'])->name('duebook.contact');
    Route::get('/due-book/statement/{contact}', [DueBookController::class, 'statement'])->name('duebook.statement');
    Route::post('/due-book/entry', [DueBookController::class, 'entry'])->name('duebook.entry')->middleware('perm:duebook.add');
    Route::delete('/due-book/entry/{entry}', [DueBookController::class, 'deleteEntry'])->name('duebook.entry.destroy')->middleware('perm:duebook.delete');
    Route::post('/due-book/remind', [DueBookController::class, 'remind'])->name('duebook.remind')->middleware('perm:duebook.add');
});

Route::get('/cashbox', [CashboxController::class, 'index'])->name('cashbox.index')->middleware('perm:cashbox.view');
Route::post('/cashbox', [CashboxController::class, 'store'])->name('cashbox.store')->middleware('perm:cashbox.add');
Route::delete('/cashbox/{txn}', [CashboxController::class, 'destroy'])->name('cashbox.destroy')->middleware('perm:cashbox.delete');
