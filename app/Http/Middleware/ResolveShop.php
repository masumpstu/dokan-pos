<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

/** Sets the current shop for logged-in shop users and blocks suspended / expired shops. */
class ResolveShop
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user->is_active === false) {
            auth()->logout();

            return redirect()->route('login')->with('error', 'আপনার অ্যাকাউন্ট বন্ধ আছে।');
        }
        $shop = $user->currentShop;
        if ($shop && ! $user->is_super_admin && ! $user->shops->contains('id', $shop->id)) {
            $shop = null;
        }
        if (! $shop) {
            $shop = $user->shops()->wherePivot('is_active', true)->first();
            if ($shop) {
                $user->update(['current_shop_id' => $shop->id]);
            }
        }
        if (! $shop) {
            return $user->is_super_admin ? redirect()->route('admin.dashboard') : redirect()->route('shop.create');
        }
        Tenant::set($shop);
        if (! $request->cookie('lang') && ! session('lang')) {
            app()->setLocale(setting('language', 'bn') === 'en' ? 'en' : 'bn');
        }
        if ($shop->status === 'suspended' && ! $user->is_super_admin) {
            return response()->view('errors.suspended', [], 403);
        }
        $billing = $request->routeIs('billing.*', 'logout', 'shop.switch', 'payment.*');
        if ($shop->isExpired() && ! $billing && ! $user->is_super_admin) {
            return redirect()->route('billing.index')->with('error', 'আপনার প্যাকেজের মেয়াদ শেষ। রিনিউ করুন।');
        }

        return $next($request);
    }
}
