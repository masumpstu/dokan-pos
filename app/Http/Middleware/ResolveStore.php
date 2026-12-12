<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * Finds the shop for a storefront request: /s/{store}, {store}.STORE_ROOT_DOMAIN, or a shop's custom domain.
 * Sets the tenant, the storefront base URL (store_url()) and counts one visit per session per day.
 */
class ResolveStore
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $slug = $route->parameter('store');
        $host = $route->parameter('storehost');
        $root = env('STORE_ROOT_DOMAIN');
        $shop = null;
        if ($slug) {
            $shop = Shop::where('slug', $slug)->first();
            app()->instance('store.base', url('/s/'.$slug));
        } elseif ($host) {
            $shop = $root && str_ends_with($host, '.'.$root) ? Shop::where('slug', substr($host, 0, -strlen('.'.$root)))->first() : null;
            $shop ??= Shop::where('custom_domain', preg_replace('/^www\./', '', $host))->first();
            app()->instance('store.base', $request->getSchemeAndHttpHost());
        }
        abort_unless($shop && $shop->status === 'active', 404);
        Tenant::set($shop);
        abort_unless(setting('store_enabled', '1') === '1', 404);
        $route->forgetParameter('store');
        $route->forgetParameter('storehost');
        URL::defaults([]);
        if (! $request->session()->has('sv'.$shop->id.now()->toDateString())) {
            $request->session()->put('sv'.$shop->id.now()->toDateString(), 1);
            DB::table('store_visits')->upsert([['shop_id' => $shop->id, 'date' => now()->toDateString(), 'visits' => 1]], ['shop_id', 'date'], ['visits' => DB::raw('visits + 1')]);
        }

        return $next($request);
    }
}
