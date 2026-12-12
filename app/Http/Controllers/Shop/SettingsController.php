<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Topup;
use App\Support\LogoColor;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Http\Request;

/** Shop profile & business settings, printer settings, font & colour customization, billing, training. */
class SettingsController extends Controller
{
    public function index()
    {
        return view('settings.index', ['s' => Settings::all(), 'shop' => Tenant::shop()]);
    }

    public function save(Request $request)
    {
        $request->merge(['vat_percent' => toEn($request->vat_percent)]);
        $data = $request->validate([
            'name' => 'required|string|max:150', 'phone' => 'nullable|string|max:20', 'email' => 'nullable|email', 'address' => 'nullable|string|max:255',
            'business_type' => 'nullable|string|max:100', 'logo' => 'nullable|image|max:2048', 'auto_theme' => 'nullable|boolean',
            'currency' => 'required|string|max:5', 'vat_percent' => 'nullable|numeric|min:0|max:100', 'invoice_prefix' => 'required|string|max:10',
            'purchase_prefix' => 'required|string|max:10', 'language' => 'required|in:bn,en', 'allow_negative_stock' => 'nullable|boolean',
        ]);
        $shop = Tenant::shop();
        $attrs = collect($data)->only(['name', 'phone', 'email', 'address', 'business_type'])->all();
        if ($request->hasFile('logo')) {
            $attrs['logo'] = store_upload($request->file('logo'), 'logos');
            if ($request->boolean('auto_theme') && ($c = LogoColor::fromFile(public_path('uploads/'.$attrs['logo'])))) {
                Settings::setShop(['color_primary' => $c, 'color_bg' => LogoColor::tint($c), 'theme' => 'logo']);
            }
        }
        $shop->update($attrs);
        Settings::setShop(collect($data)->only(['currency', 'invoice_prefix', 'purchase_prefix', 'language'])->all()
            + ['vat_percent' => $data['vat_percent'] ?? 0, 'allow_negative_stock' => $request->boolean('allow_negative_stock') ? '1' : '0']);
        cookie()->queue(cookie()->forget('lang'));

        return back()->with('success', __('সেটিংস সেভ হয়েছে।'));
    }

    public function printer()
    {
        return view('settings.printer', ['s' => Settings::all()]);
    }

    public function savePrinter(Request $request)
    {
        $data = $request->validate(['printer_type' => 'required|in:58mm,80mm,a4', 'invoice_header' => 'nullable|string|max:500', 'invoice_footer' => 'nullable|string|max:500']);
        Settings::setShop($data + ['invoice_show_logo' => $request->boolean('invoice_show_logo') ? '1' : '0']);

        return back()->with('success', __('প্রিন্টার সেটিং সেভ হয়েছে।'));
    }

    /** Shared by shops (scope = current shop) and the super admin (scope = platform). */
    public static function appearanceView(?int $scope, string $action, string $reset)
    {
        return view('settings.appearance', ['s' => Settings::all($scope), 'themes' => Settings::themes(), 'fonts' => Settings::fonts(), 'action' => $action, 'reset' => $reset]);
    }

    public function appearance()
    {
        return static::appearanceView(Tenant::id(), route('settings.appearance.save'), route('settings.appearance.reset'));
    }

    public static function saveAppearanceFor(Request $request, ?int $scope): void
    {
        $data = $request->validate([
            'theme' => 'nullable|string|max:20', 'color_primary' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'color_secondary' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'color_bg' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'color_surface' => 'required|regex:/^#[0-9a-fA-F]{6}$/', 'color_text' => 'required|regex:/^#[0-9a-fA-F]{6}$/',
            'font_heading' => 'required|string|max:60', 'font_body' => 'required|string|max:60', 'font_size_desktop' => 'required|integer|min:12|max:24',
            'font_size_mobile' => 'required|integer|min:12|max:22', 'line_height' => 'required|numeric|min:1.2|max:2.2', 'radius' => 'required|integer|min:0|max:28',
            'numerals' => 'required|in:bn,en', 'custom_font_name' => 'nullable|string|max:60', 'custom_font_file' => 'nullable|file|max:4096',
            'favicon' => 'nullable|image|max:512', 'header_image' => 'nullable|image|max:4096',
        ]);
        $vals = collect($data)->except(['custom_font_file', 'favicon', 'header_image'])->all();
        $vals['dark_mode_default'] = $request->boolean('dark_mode_default') ? '1' : '0';
        $vals['show_bangla_year'] = $request->boolean('show_bangla_year') ? '1' : '0';
        if ($request->hasFile('custom_font_file')) {
            $ext = strtolower($request->file('custom_font_file')->getClientOriginalExtension());
            abort_unless(in_array($ext, ['ttf', 'otf', 'woff', 'woff2']), 422, __('শুধু ttf, otf, woff, woff2 ফন্ট'));
            $vals['custom_font_file'] = store_upload($request->file('custom_font_file'), 'fonts');
            $vals['custom_font_name'] = $data['custom_font_name'] ?: 'CustomFont';
        }
        foreach (['favicon', 'header_image'] as $f) {
            if ($request->hasFile($f)) {
                $vals[$f] = store_upload($request->file($f), 'branding');
            }
        }
        $scope ? Settings::setShop($vals) : Settings::set($vals);
    }

    public function saveAppearance(Request $request)
    {
        static::saveAppearanceFor($request, Tenant::id());

        return back()->with('success', __('ডিজাইন সেভ হয়েছে।'));
    }

    public function resetAppearance()
    {
        Settings::resetAppearance(Tenant::id());

        return back()->with('success', __('ডিফল্ট ডিজাইনে ফেরানো হয়েছে।'));
    }

    public function billing()
    {
        $shop = Tenant::shop()->load('plan');
        $plans = Plan::where('is_active', true)->where('price', '>', 0)->orderBy('sort')->get();
        $history = Topup::where('type', 'subscription')->with('plan')->latest()->limit(20)->get();

        return view('settings.billing', compact('shop', 'plans', 'history') + ['gateway' => Settings::platform('payment_gateway', 'manual')]);
    }

    public function renew(Request $request)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id', 'payment_method' => 'required|in:bkash,nagad,rocket,bank,gateway', 'trx_id' => 'required_unless:payment_method,gateway|nullable|string|max:100']);
        $plan = Plan::findOrFail($data['plan_id']);
        $t = Topup::create(['type' => 'subscription', 'plan_id' => $plan->id, 'amount' => $plan->price, 'payment_method' => $data['payment_method'],
            'trx_id' => $data['trx_id'] ?? null, 'gateway' => $data['payment_method'] === 'gateway' ? Settings::platform('payment_gateway') : 'manual', 'user_id' => auth()->id()]);
        if ($data['payment_method'] === 'gateway' && \Illuminate\Support\Facades\Route::has('payment.pay')) {
            return redirect()->route('payment.pay', ['topup' => $t->id]);
        }

        return back()->with('success', __('রিনিউ অনুরোধ জমা হয়েছে। পেমেন্ট যাচাই হলে চালু হবে।'));
    }

    public function training()
    {
        $videos = collect(Settings::json('training_videos'))->filter(fn ($v) => ! empty($v['url']))->map(function ($v) {
            preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $v['url'], $m);

            return $v + ['id' => $m[1] ?? null];
        })->filter(fn ($v) => $v['id'])->values();

        return view('settings.training', compact('videos'));
    }
}
