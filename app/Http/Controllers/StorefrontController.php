<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\StorePage;
use App\Services\OnlineOrderService;
use App\Support\Settings;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    protected function base()
    {
        return Product::with('variants')->where('is_online', true)->where('is_active', true);
    }

    public function home(Request $request)
    {
        $featured = $this->base()->where('is_featured', true)->latest()->limit(8)->get();
        $q = $this->base()->search($request->q);
        if ($request->filled('category')) {
            $q->where(fn ($w) => $w->where('category_id', $request->category)->orWhere('subcategory_id', $request->category));
        }
        $q = match ($request->sort) { 'price' => $q->orderBy('sale_price'), 'price_desc' => $q->orderByDesc('sale_price'), 'name' => $q->orderBy('name'), default => $q->latest() };
        $products = $q->paginate(24)->withQueryString();
        $categories = Category::whereNull('parent_id')->whereHas('products', fn ($p) => $p->where('is_online', true))->orderBy('sort')->get();

        return view('storefront.home', compact('featured', 'products', 'categories'));
    }

    public function product(int $id)
    {
        $product = $this->base()->findOrFail($id);
        $related = $this->base()->where('id', '!=', $product->id)->where('category_id', $product->category_id)->limit(4)->get();

        return view('storefront.product', compact('product', 'related'));
    }

    public function cart()
    {
        return view('storefront.cart', ['s' => Settings::all()]);
    }

    /** Cart lines from localStorage are re-priced here before checkout. */
    public function cartData(Request $request)
    {
        $ids = collect($request->input('items', []))->pluck('product_id')->filter()->unique();
        $products = $this->base()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($request->input('items', []))->map(function ($i) use ($products) {
            $p = $products[$i['product_id'] ?? 0] ?? null;
            if (! $p) {
                return null;
            }
            $v = ! empty($i['variant_id']) ? $p->variants->firstWhere('id', (int) $i['variant_id']) : null;

            return ['product_id' => $p->id, 'variant_id' => $v?->id, 'name' => $p->name.($v ? ' - '.$v->name : ''), 'image' => $p->imageUrl(),
                'price' => (float) ($v ? $v->sale_price : $p->storePrice()), 'qty' => max(1, (int) ($i['qty'] ?? 1)),
                'stock' => $p->track_stock ? (float) ($v ? $v->stock : $p->stock) : 9999];
        })->filter()->values();
    }

    public function promo(Request $request)
    {
        $p = PromoCode::whereRaw('upper(code) = ?', [strtoupper(trim((string) $request->code))])->first();
        $err = null;
        $d = $p?->discountFor((float) $request->subtotal, $err);

        return $d === null ? response()->json(['ok' => false, 'message' => $p ? $err : __('প্রোমো কোড সঠিক নয়')]) : response()->json(['ok' => true, 'discount' => $d]);
    }

    public function checkout(Request $request, OnlineOrderService $svc)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'phone' => ['required', 'regex:/^(\+?88)?01[3-9]\d{8}$/'], 'email' => 'nullable|email',
            'address' => 'required|string|max:500', 'area' => 'required|in:inside,outside', 'note' => 'nullable|string|max:500',
            'promo_code' => 'nullable|string|max:40', 'payment_method' => 'nullable|in:cod,online',
            'items' => 'required|array|min:1', 'items.*.product_id' => 'required|integer', 'items.*.variant_id' => 'nullable|integer', 'items.*.qty' => 'required|integer|min:1|max:999',
        ], ['phone.regex' => __('সঠিক মোবাইল নম্বর দিন।')]);
        $request->merge(['phone' => toEn($request->phone)]);
        $order = $svc->place($data, $request->ip());
        $url = store_url('order/'.$order->number);
        if (($data['payment_method'] ?? 'cod') === 'online' && \Illuminate\Support\Facades\Route::has('payment.order')) {
            $url = route('payment.order', ['orderId' => $order->id]);
        }

        return response()->json(['ok' => true, 'redirect' => $url]);
    }

    public function order(string $number)
    {
        $order = OnlineOrder::with('items')->where('number', $number)->firstOrFail();

        return view('storefront.order', compact('order'));
    }

    public function track(Request $request)
    {
        $order = $request->filled('number') ? OnlineOrder::with('items')->where('number', trim($request->number))
            ->where('phone', \App\Services\Sms\SmsService::normalize((string) $request->phone))->first() : null;

        return view('storefront.track', compact('order'));
    }

    public function page(string $slug)
    {
        $page = StorePage::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('storefront.page', compact('page'));
    }
}
