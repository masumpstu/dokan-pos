<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** Expired / expiring products and warranty products with lookup by invoice number or serial. */
class ExpiryController extends Controller
{
    public function index(Request $request)
    {
        $days = (int) $request->input('days', 30);
        $expired = Product::whereNotNull('expiry_date')->whereDate('expiry_date', '<', now())->orderBy('expiry_date')->get();
        $soon = Product::whereNotNull('expiry_date')->whereDate('expiry_date', '>=', now())->whereDate('expiry_date', '<=', now()->addDays($days))->orderBy('expiry_date')->get();

        return view('expiry.index', compact('expired', 'soon', 'days'));
    }

    public function warranty(Request $request)
    {
        $products = Product::where('warranty_days', '>', 0)->orderBy('name')->get();
        $results = collect();
        if ($s = trim((string) $request->q)) {
            $results = InvoiceItem::with(['invoice.contact'])->whereNotNull('warranty_until')
                ->whereHas('invoice', fn ($q) => $q->where('shop_id', Tenant::id()))
                ->where(fn ($w) => $w->where('serial', $s)->orWhereHas('invoice', fn ($q) => $q->where('number', $s)->orWhere('customer_phone', toEn($s))
                    ->orWhereHas('contact', fn ($c) => $c->where('phone', toEn($s)))))->latest()->limit(50)->get();
        }
        $active = InvoiceItem::with('invoice')->whereHas('invoice', fn ($q) => $q->where('shop_id', Tenant::id()))->whereDate('warranty_until', '>=', now())->count();

        return view('expiry.warranty', compact('products', 'results', 'active'));
    }
}
