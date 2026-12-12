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

    /** SMTP settings saved by the super admin (no .env editing needed on cPanel). */
    public static function applyMailSettings(): void
    {
        if (! file_exists(storage_path('installed'))) {
            return;
        }
        $host = \App\Support\Settings::platform('mail_host');
        if (! $host) {
            return;
        }
        $enc = \App\Support\Settings::platform('mail_encryption', 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) \App\Support\Settings::platform('mail_port', 587),
            'mail.mailers.smtp.username' => \App\Support\Settings::platform('mail_username'),
            'mail.mailers.smtp.password' => \App\Support\Settings::platform('mail_password'),
            'mail.mailers.smtp.scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
            'mail.from.address' => \App\Support\Settings::platform('mail_from') ?: \App\Support\Settings::platform('mail_username'),
            'mail.from.name' => \App\Support\Settings::platform('site_name'),
        ]);
    }

    public function boot(): void
    {
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'invoice' => \App\Models\Invoice::class, 'product' => \App\Models\Product::class, 'contact' => \App\Models\Contact::class,
            'expense' => \App\Models\Expense::class, 'due_entry' => DueEntry::class, 'online_order' => \App\Models\OnlineOrder::class,
        ]);
        Route::model('entry', DueEntry::class);
        Route::model('txn', CashTransaction::class);
        Paginator::defaultView('partials.pagination');
        static::applyMailSettings();
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
