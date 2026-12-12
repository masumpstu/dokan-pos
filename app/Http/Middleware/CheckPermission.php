<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Route middleware: ->middleware('perm:products.view') */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        foreach ($permissions as $p) {
            if (! $request->user()?->canDo($p)) {
                abort(403, 'এই কাজের অনুমতি আপনার নেই।');
            }
        }

        return $next($request);
    }
}
