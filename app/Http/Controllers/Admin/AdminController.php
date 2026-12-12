<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Shop\SettingsController;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Shop;
use App\Models\ShopNotification;
use App\Models\SmsLog;
use App\Models\Topup;
use App\Models\User;
use App\Services\Sms\SmsService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/** Super admin panel: shops, plans, payments/top-ups, SMS gateway, global settings & login methods, training videos, platform design. */
class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = [
            'shops' => Shop::count(), 'active' => Shop::where('status', 'active')->where(fn ($q) => $q->whereNull('plan_expires_at')->orWhere('plan_expires_at', '>=', now()->toDateString()))->count(),
            'expired' => Shop::where('plan_expires_at', '<', now()->toDateString())->count(), 'users' => User::count(),
            'revenue' => (float) Topup::withoutGlobalScopes()->whereIn('status', ['approved', 'completed', 'paid'])->sum('amount'),
            'month_revenue' => (float) Topup::withoutGlobalScopes()->whereIn('status', ['approved', 'completed', 'paid'])->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'pending' => Topup::withoutGlobalScopes()->where('status', 'pending')->count(),
            'sms_today' => SmsLog::withoutGlobalScopes()->whereDate('created_at', now())->sum('segments'),
            'sales_today' => (float) Invoice::withoutGlobalScopes()->whereIn('type', ['sale', 'quick_sale'])->whereDate('invoice_date', now())->sum('total'),
        ];
        $recentShops = Shop::with('plan', 'owner')->latest()->limit(8)->get();
        $pending = Topup::withoutGlobalScopes()->with('shopRel')->where('status', 'pending')->latest()->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recentShops', 'pending'));
    }

    public function shops(Request $request)
    {
        $shops = Shop::with('plan', 'owner')->withCount('users')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('slug', 'like', "%$s%")))
            ->when($request->status === 'expired', fn ($q) => $q->where('plan_expires_at', '<', now()->toDateString()))
            ->when(in_array($request->status, ['active', 'suspended', 'pending']), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.shops', compact('shops'));
    }

    public function shop(Shop $shop)
    {
        $shop->load('plan', 'users');
        $stats = [
            'products' => \App\Models\Product::withoutGlobalScopes()->where('shop_id', $shop->id)->count(),
            'invoices' => Invoice::withoutGlobalScopes()->where('shop_id', $shop->id)->count(),
            'sales' => (float) Invoice::withoutGlobalScopes()->where('shop_id', $shop->id)->whereIn('type', ['sale', 'quick_sale'])->sum('total'),
        ];
        $topups = Topup::withoutGlobalScopes()->where('shop_id', $shop->id)->latest()->limit(15)->get();

        return view('admin.shop', ['shop' => $shop, 'stats' => $stats, 'topups' => $topups, 'plans' => Plan::orderBy('sort')->get()]);
    }

    public function updateShop(Request $request, Shop $shop)
    {
        $data = $request->validate(['status' => 'required|in:active,suspended,pending', 'plan_id' => 'nullable|exists:plans,id', 'plan_expires_at' => 'nullable|date',
            'add_sms' => 'nullable|integer|min:-100000|max:100000', 'custom_domain' => 'nullable|string|max:150']);
        $shop->update(collect($data)->only(['status', 'plan_id', 'plan_expires_at', 'custom_domain'])->all());
        if (! empty($data['add_sms'])) {
            $shop->increment('sms_balance', (int) $data['add_sms']);
        }

        return back()->with('success', __('দোকান আপডেট হয়েছে।'));
    }

    public function enterShop(Request $request, Shop $shop)
    {
        $request->user()->update(['current_shop_id' => $shop->id]);

        return redirect()->route('dashboard')->with('info', __('আপনি এখন এই দোকানের প্যানেল দেখছেন (সুপার অ্যাডমিন হিসেবে)।'));
    }

    public function plans()
    {
        return view('admin.plans', ['plans' => Plan::orderBy('sort')->get()]);
    }

    public function savePlan(Request $request, ?Plan $plan = null)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'price' => 'required|numeric|min:0', 'duration_days' => 'required|integer|min:1',
            'max_products' => 'nullable|integer|min:0', 'max_users' => 'nullable|integer|min:0', 'free_sms' => 'nullable|integer|min:0', 'sort' => 'nullable|integer']);
        $data += ['online_shop' => $request->boolean('online_shop'), 'is_active' => $request->boolean('is_active', true)];
        $data = array_map(fn ($v) => $v ?? 0, $data);
        $plan?->exists ? $plan->update($data) : Plan::create($data);

        return back()->with('success', __('প্যাকেজ সেভ হয়েছে।'));
    }

    public function payments(Request $request)
    {
        $items = Topup::withoutGlobalScopes()->with('shopRel', 'plan')->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))->latest()->paginate(30)->withQueryString();

        return view('admin.payments', compact('items'));
    }

    public function processPayment(Request $request, int $id)
    {
        $t = Topup::withoutGlobalScopes()->findOrFail($id);
        $data = $request->validate(['action' => 'required|in:approve,reject,complete', 'admin_note' => 'nullable|string|max:255']);
        if ($data['action'] === 'approve') {
            $t->fulfil();
        } elseif ($data['action'] === 'complete') {
            $t->update(['status' => 'completed', 'processed_at' => now()]);
        } else {
            $t->update(['status' => 'rejected', 'processed_at' => now()]);
            ShopNotification::notify($t->shop_id, 'payment', __('পেমেন্ট বাতিল').' — '.__(Topup::TYPES[$t->type]), $data['admin_note'] ?? null);
        }
        if (! empty($data['admin_note'])) {
            $t->update(['admin_note' => $data['admin_note']]);
        }

        return back()->with('success', __('আপডেট হয়েছে।'));
    }

    public function settings()
    {
        $s = Settings::all(null);
        if (! $s['cron_token']) {
            Settings::set(['cron_token' => Str::random(32)]);
            $s = Settings::all(null);
        }

        return view('admin.settings', ['s' => $s, 'php' => PHP_BINARY]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['site_name' => 'required|string|max:100', 'support_whatsapp' => 'nullable|string|max:20', 'support_phone' => 'nullable|string|max:20',
            'trial_days' => 'required|integer|min:0|max:365', 'sms_price' => 'required|numeric|min:0', 'manual_payment_info' => 'nullable|string|max:1000']);
        $flags = [];
        $mail = $request->validate(['mail_host' => 'nullable|string|max:150', 'mail_port' => 'nullable|integer', 'mail_username' => 'nullable|string|max:150',
            'mail_password' => 'nullable|string|max:255', 'mail_encryption' => 'nullable|in:tls,ssl,none', 'mail_from' => 'nullable|email']);
        if (($mail['mail_password'] ?? '') === '') {
            unset($mail['mail_password']);
        }
        Settings::set(array_map(fn ($v) => $v ?? '', $mail));
        foreach (['login_password', 'login_email', 'login_otp', 'login_email_otp', 'register_otp', 'allow_registration'] as $f) {
            $flags[$f] = $request->boolean($f) ? '1' : '0';
        }
        if ($flags['login_email_otp'] === '1' && ! ($mail['mail_host'] ?? Settings::platform('mail_host'))) {
            return back()->with('error', __('ইমেইল ওটিপির জন্য আগে SMTP সেটিং দিন।'));
        }
        if ($flags['login_password'] === '0' && $flags['login_otp'] === '0' && $flags['login_email_otp'] === '0') {
            return back()->with('error', __('অন্তত একটি লগইন পদ্ধতি চালু রাখুন।'));
        }
        Settings::set($data + $flags);

        if ($request->filled('test_email')) {
            try {
                \App\Providers\AppServiceProvider::applyMailSettings();
                \Illuminate\Support\Facades\Mail::raw('Test e-mail / টেস্ট ইমেইল — '.Settings::platform('site_name'), fn ($m) => $m->to($request->test_email)->subject('Test'));

                return back()->with('success', __('টেস্ট ইমেইল পাঠানো হয়েছে।'));
            } catch (\Throwable $e) {
                return back()->with('error', __('ইমেইল যায়নি').': '.$e->getMessage());
            }
        }

        return back()->with('success', __('সেটিংস সেভ হয়েছে।'));
    }

    public function sms()
    {
        return view('admin.sms', ['driver' => Settings::platform('sms_driver'), 'config' => Settings::json('sms_config'), 'drivers' => SmsService::drivers(),
            'logs' => SmsLog::withoutGlobalScopes()->latest()->paginate(30)]);
    }

    public function saveSms(Request $request, SmsService $sms)
    {
        $data = $request->validate(['sms_driver' => 'required|in:'.implode(',', array_keys(SmsService::drivers())), 'config' => 'nullable|array', 'test_phone' => 'nullable|string']);
        Settings::set(['sms_driver' => $data['sms_driver'], 'sms_config' => $data['config'][$data['sms_driver']] ?? []]);
        if (! empty($data['test_phone'])) {
            $r = $sms->send($data['test_phone'], Settings::platform('site_name').': Test SMS / টেস্ট এসএমএস', 'general');

            return back()->with($r['sent'] ? 'success' : 'error', $r['sent'] ? __('টেস্ট এসএমএস পাঠানো হয়েছে।') : ($r['error'] ?? 'Failed'));
        }

        return back()->with('success', __('এসএমএস গেটওয়ে সেভ হয়েছে।'));
    }

    public function training()
    {
        return view('admin.training', ['videos' => Settings::json('training_videos')]);
    }

    public function saveTraining(Request $request)
    {
        $rows = collect($request->input('videos', []))->filter(fn ($v) => ! empty($v['url']))->map(fn ($v) => ['title' => (string) ($v['title'] ?? ''), 'url' => (string) $v['url']])->values()->all();
        Settings::set(['training_videos' => $rows]);

        return back()->with('success', __('সেভ হয়েছে।'));
    }

    public function appearance()
    {
        return SettingsController::appearanceView(null, route('admin.appearance.save'), route('admin.appearance.reset'));
    }

    public function saveAppearance(Request $request)
    {
        SettingsController::saveAppearanceFor($request, null);

        return back()->with('success', __('ডিজাইন সেভ হয়েছে।'));
    }

    public function resetAppearance()
    {
        Settings::resetAppearance(null);

        return back()->with('success', __('ডিফল্টে ফেরানো হয়েছে।'));
    }

    public function gateway()
    {
        return view('admin.gateway', ['s' => Settings::all(null), 'custom' => Settings::json('custom_gateway'),
            'payments' => \App\Models\GatewayPayment::with('shop')->latest()->paginate(25)]);
    }

    public function saveGateway(Request $request)
    {
        $data = $request->validate(['payment_gateway' => 'required|in:manual,paygate,custom', 'paygate_url' => 'nullable|url|max:255',
            'paygate_secret' => 'nullable|string|max:255', 'paygate_webhook_secret' => 'nullable|string|max:255', 'custom' => 'nullable|array']);
        $vals = collect($data)->except('custom')->all();
        foreach (['paygate_secret', 'paygate_webhook_secret'] as $k) {
            if (($vals[$k] ?? '') === '') {
                unset($vals[$k]); // keep the saved secret when the field is left blank
            }
        }
        $custom = array_merge(Settings::json('custom_gateway'), array_filter((array) ($data['custom'] ?? []), fn ($v) => $v !== null));
        Settings::set($vals + ['custom_gateway' => $custom]);

        return back()->with('success', __('পেমেন্ট গেটওয়ে সেভ হয়েছে।'));
    }

    /** After uploading a new version: run pending migrations without Terminal. */
    public function migrate()
    {
        @set_time_limit(300);
        try {
            Artisan::call('migrate', ['--force' => true]);
            \App\Services\ShopService::syncPermissions();
            Artisan::call('view:clear');
            $out = trim(Artisan::output());
        } catch (\Throwable $e) {
            return back()->with('error', __('ডাটাবেস আপডেট ব্যর্থ').': '.$e->getMessage());
        }

        return back()->with('success', __('ডাটাবেস আপডেট হয়েছে।').' '.\Illuminate\Support\Str::limit(strip_tags($out), 300));
    }

    public function clearCache()
    {
        foreach (['config:clear', 'view:clear', 'route:clear', 'cache:clear'] as $c) {
            try {
                Artisan::call($c);
            } catch (\Throwable $e) {
            }
        }

        return back()->with('success', __('ক্যাশ পরিষ্কার হয়েছে।'));
    }
}
