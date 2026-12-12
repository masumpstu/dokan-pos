<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $installed = file_exists(storage_path('installed'));
        if (! $installed && ! $request->is('install', 'install/*')) {
            return redirect('/install');
        }

        return $next($request);
    }
}
