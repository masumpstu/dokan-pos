<?php

namespace App\Providers;

use App\Models\CashTransaction;
use App\Models\DueEntry;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'invoice' => \App\Models\Invoice::class, 'product' => \App\Models\Product::class, 'contact' => \App\Models\Contact::class,
            'expense' => \App\Models\Expense::class, 'due_entry' => DueEntry::class, 'online_order' => \App\Models\OnlineOrder::class,
        ]);
        Route::model('entry', DueEntry::class);
        Route::model('txn', CashTransaction::class);
        Paginator::defaultView('partials.pagination');
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
