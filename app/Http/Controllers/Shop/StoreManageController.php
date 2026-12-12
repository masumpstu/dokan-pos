<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\OnlineOrder;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\StorePage;
use App\Services\CourierService;
use App\Services\OnlineOrderService;
use App\Support\Settings;
use App\Support\Tenant;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Online shop management: stats, link + QR, settings, products, orders, couriers, promo codes, pages, fraud check. */
class StoreManageController extends Controller
{
    public function index()
    {
        $shop = Tenant::shop();
        $stats = [
            'active' => OnlineOrder::whereIn('status', OnlineOrder::ACTIVE)->count(),
            'products' => Product::where('is_online', true)->count(),
            'earnings' => (float) OnlineOrder::where('status', 'delivered')->sum('total'),
            'visits' => (int) DB::table('store_visits')->where('shop_id', $shop->id)->sum('visits'),
            'today_visits' => (int) DB::table('store_visits')->where('shop_id', $shop->id)->where('date', now()->toDateString())->value('visits'),
        ];
        $url = $shop->storeUrl();
        $qr = (new Builder(writer: new SvgWriter, data: $url, size: 220, margin: 6))->build()->getString();
        $recent = OnlineOrder::latest()->limit(8)->get();

        return view('store.manage', compact('stats', 'url', 'qr', 'recent'));
    }

    public function settings()
    {
        return view('store.settings', ['gw' => Settings::json('shop_gateway'), 's' => Settings::all(), 'courier' => app(CourierService::class)->config(), 'pages' => StorePage::get()->keyBy('slug')]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'store_enabled' => 'nullable|boolean', 'store_title' => 'nullable|string|max:150', 'store_tagline' => 'nullable|string|max:255',
            'store_theme' => 'nullable|in:classic,modern,minimal', 'store_meta_title' => 'nullable|string|max:150', 'store_meta_description' => 'nullable|string|max:300',
            'store_delivery_charge_inside' => 'nullable|numeric|min:0', 'store_delivery_charge_outside' => 'nullable|numeric|min:0',
            'store_cod' => 'nullable|boolean', 'store_online_payment' => 'nullable|boolean', 'store_facebook' => 'nullable|url|max:255',
            'store_whatsapp' => 'nullable|string|max:20', 'store_map_embed' => 'nullable|string|max:2000', 'store_banner' => 'nullable|image|max:4096',
            'slug' => 'nullable|alpha_dash|max:50', 'custom_domain' => 'nullable|string|max:150',
            'courier' => 'nullable|array', 'pages' => 'nullable|array', 'pages.*' => 'nullable|string|max:20000',
        ]);
        $shop = Tenant::shop();
        $vals = collect($data)->except(['store_banner', 'slug', 'custom_domain', 'courier', 'pages'])->all();
        foreach (['store_enabled', 'store_cod', 'store_online_payment'] as $b) {
            $vals[$b] = $request->boolean($b) ? '1' : '0';
        }
        if ($request->hasFile('store_banner')) {
            $vals['store_banner'] = store_upload($request->file('store_banner'), 'store');
        }
        if ($request->has('courier')) {
            $vals['courier'] = $request->input('courier');
        }
        if ($request->has('shop_gateway_driver')) {
            $old = Settings::json('shop_gateway');
            $g = ['driver' => $request->input('shop_gateway_driver'), 'url' => $request->input('shop_gateway_url', $old['url'] ?? '')];
            foreach (['secret', 'webhook_secret'] as $k) {
                $g[$k] = $request->filled('shop_gateway_'.$k) ? $request->input('shop_gateway_'.$k) : ($old[$k] ?? '');
            }
            $custom = array_filter((array) $request->input('shop_gateway_custom', []), fn ($v) => $v !== null);
            if (empty($custom['webhook_secret'])) {
                $custom['webhook_secret'] = $old['custom']['webhook_secret'] ?? '';
            }
            $g['custom'] = $custom;
            $vals['shop_gateway'] = $g;
        }
        Settings::setShop($vals);
        if (! empty($data['slug']) && $data['slug'] !== $shop->slug) {
            $slug = Str::slug($data['slug']);
            if (\App\Models\Shop::where('slug', $slug)->where('id', '!=', $shop->id)->exists() || in_array($slug, ['www', 'admin', 'api', 'app'])) {
                return back()->with('error', __('এই লিংক নামটি আগেই নেওয়া হয়েছে।'));
            }
            $shop->update(['slug' => $slug]);
        }
        $domain = strtolower(trim((string) ($data['custom_domain'] ?? ''), " /")) ?: null;
        $domain = $domain ? preg_replace('#^https?://#', '', $domain) : null;
        if ($domain !== $shop->custom_domain) {
            if ($domain && \App\Models\Shop::where('custom_domain', $domain)->where('id', '!=', $shop->id)->exists()) {
                return back()->with('error', __('এই ডোমেইন অন্য দোকানে ব্যবহার হচ্ছে।'));
            }
            $shop->update(['custom_domain' => $domain]);
        }
        foreach ((array) $request->input('pages', []) as $slug => $body) {
            if (array_key_exists($slug, StorePage::DEFAULTS)) {
                StorePage::updateOrCreate(['slug' => $slug], ['title' => StorePage::DEFAULTS[$slug], 'body' => $body, 'is_active' => trim((string) $body) !== '']);
            }
        }

        return back()->with('success', __('সেটিংস সেভ হয়েছে।'));
    }

    public function products(Request $request)
    {
        $products = Product::search($request->q)->when($request->filter === 'online', fn ($q) => $q->where('is_online', true))
            ->when($request->filter === 'featured', fn ($q) => $q->where('is_featured', true))->orderBy('name')->paginate(40)->withQueryString();

        return view('store.products', compact('products'));
    }

    public function toggleProduct(Request $request, Product $product)
    {
        $field = $request->input('field') === 'is_featured' ? 'is_featured' : 'is_online';
        $product->update([$field => ! $product->{$field}]);

        return $request->expectsJson() ? response()->json([$field => $product->{$field}]) : back();
    }

    public function bulkProducts(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer', 'action' => 'required|in:online,offline,feature,unfeature']);
        $set = match ($data['action']) { 'online' => ['is_online' => true], 'offline' => ['is_online' => false], 'feature' => ['is_featured' => true, 'is_online' => true], 'unfeature' => ['is_featured' => false] };
        Product::whereIn('id', $data['ids'])->update($set);

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function orders(Request $request)
    {
        $orders = OnlineOrder::withCount('items')->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhere('phone', 'like', '%'.toEn($s).'%')->orWhere('customer_name', 'like', "%$s%")))
            ->latest()->paginate(25)->withQueryString();
        $counts = OnlineOrder::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        return view('store.orders', compact('orders', 'counts'));
    }

    public function showOrder(OnlineOrder $order)
    {
        $order->load('items', 'invoice');
        $fraud = OnlineOrderService::fraudCheck($order->phone);

        return view('store.order', ['order' => $order, 'fraud' => $fraud, 'couriers' => array_filter(app(CourierService::class)->config(), fn ($c) => array_filter((array) $c))]);
    }

    public function updateOrder(Request $request, OnlineOrder $order, OnlineOrderService $svc)
    {
        $data = $request->validate(['status' => 'required|in:'.implode(',', array_keys(OnlineOrder::STATUS)), 'tracking_code' => 'nullable|string|max:100', 'courier' => 'nullable|string|max:20']);
        $svc->setStatus($order, $data['status']);
        $order->update(array_filter(['tracking_code' => $data['tracking_code'] ?? null, 'courier' => $data['courier'] ?? null]));

        return back()->with('success', __('অর্ডার আপডেট হয়েছে।'));
    }

    public function sendCourier(Request $request, OnlineOrder $order, CourierService $courier, OnlineOrderService $svc)
    {
        $data = $request->validate(['partner' => 'required|in:steadfast,pathao,redx', 'city_id' => 'nullable|integer', 'zone_id' => 'nullable|integer', 'area_id' => 'nullable|integer', 'weight' => 'nullable|numeric']);
        $r = $courier->send($order->load('items'), $data['partner'], $data);
        $order->update(['courier' => $data['partner'], 'courier_response' => mb_substr($r['message'], 0, 2000), 'tracking_code' => $r['tracking'] ?? $order->tracking_code]);
        if ($r['ok']) {
            $svc->setStatus($order, 'shipped');
        }

        return back()->with($r['ok'] ? 'success' : 'error', $r['ok'] ? __('কুরিয়ারে পাঠানো হয়েছে। ট্র্যাকিং').': '.$r['tracking'] : __('কুরিয়ার API ব্যর্থ').': '.mb_substr($r['message'], 0, 200));
    }

    public function fraud(Request $request)
    {
        $result = $request->filled('phone') ? OnlineOrderService::fraudCheck($request->phone) : null;
        $orders = $request->filled('phone') ? OnlineOrder::where('phone', \App\Services\Sms\SmsService::normalize($request->phone))->latest()->get() : collect();

        return view('store.fraud', compact('result', 'orders'));
    }

    public function promos()
    {
        return view('store.promos', ['promos' => PromoCode::latest()->get()]);
    }

    public function savePromo(Request $request)
    {
        $data = $request->validate(['code' => 'required|alpha_dash|max:40', 'type' => 'required|in:percent,amount', 'value' => 'required|numeric|min:0.01',
            'min_order' => 'nullable|numeric|min:0', 'max_discount' => 'nullable|numeric|min:0', 'max_uses' => 'nullable|integer|min:1', 'expires_at' => 'nullable|date']);
        PromoCode::updateOrCreate(['code' => strtoupper($data['code'])], ['type' => $data['type'], 'value' => $data['value'], 'min_order' => $data['min_order'] ?? 0,
            'max_discount' => $data['max_discount'] ?? null, 'max_uses' => $data['max_uses'] ?? null, 'expires_at' => $data['expires_at'] ?? null, 'is_active' => true]);

        return back()->with('success', __('প্রোমো কোড সেভ হয়েছে।'));
    }

    public function togglePromo(PromoCode $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back();
    }

    public function deletePromo(PromoCode $promo)
    {
        $promo->delete();

        return back();
    }
}
