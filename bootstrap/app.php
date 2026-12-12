<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// First run on cPanel (no Terminal): create .env from .env.example with a fresh APP_KEY so the web installer can start.
(function () {
    $base = dirname(__DIR__);
    $env = $base.'/.env';
    if (! file_exists($env) && file_exists($base.'/.env.example') && is_writable($base)) {
        @copy($base.'/.env.example', $env);
    }
    if (is_file($env) && is_writable($env) && preg_match('/^APP_KEY=\s*$/m', (string) file_get_contents($env))) {
        $key = 'base64:'.base64_encode(random_bytes(32));
        @file_put_contents($env, preg_replace('/^APP_KEY=\s*$/m', 'APP_KEY='.$key, (string) file_get_contents($env), 1));
    }
})();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [\App\Http\Middleware\EnsureInstalled::class], append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->encryptCookies(except: ['numerals', 'lang']);
        $middleware->alias([
            'shop' => \App\Http\Middleware\ResolveShop::class,
            'perm' => \App\Http\Middleware\CheckPermission::class,
            'superadmin' => \App\Http\Middleware\SuperAdmin::class,
        ]);
        // The shop must be resolved before route-model binding so bound models are scoped to it.
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\ResolveShop::class);
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\SuperAdmin::class);
        // Payment gateway webhooks post without a CSRF token.
        $middleware->validateCsrfTokens(except: ['payment/webhook/*', 'cron/*']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
