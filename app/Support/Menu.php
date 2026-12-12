<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class Menu
{
    /** Sidebar groups: [label, items[route, label, icon, colour, permission, active-pattern]] */
    public static function groups(): array
    {
        $g = [
            ['প্রধান', [
                ['dashboard', 'ড্যাশবোর্ড', 'home', 'bg-sky-500', 'dashboard.view', 'dashboard'],
                ['pos.index', 'বিক্রি করুন', 'cart', 'bg-emerald-500', 'sales.add', 'pos.*'],
                ['quick-sell.create', 'দ্রুত বিক্রি', 'bolt', 'bg-amber-500', 'sales.add', 'quick-sell.*'],
                ['purchase.create', 'কেনা', 'bag', 'bg-blue-600', 'purchases.add', 'purchase.*'],
                ['duebook.index', 'বাকির খাতা', 'book', 'bg-rose-500', 'duebook.view', 'duebook.*'],
                ['cashbox.index', 'ক্যাশবক্স', 'cash', 'bg-green-600', 'cashbox.view', 'cashbox.*'],
                ['products.index', 'পণ্য', 'box', 'bg-orange-500', 'products.view', 'products.*|categories.*'],
                ['stock.index', 'স্টক', 'layers', 'bg-teal-500', 'stock.view', 'stock.*'],
                ['contacts.index', 'কন্টাক্ট', 'users', 'bg-indigo-500', 'contacts.view', 'contacts.*'],
            ]],
            ['খাতা', [
                ['ledger.sales', 'বিক্রির খাতা', 'receipt', 'bg-emerald-600', 'sales.view', 'ledger.sales|invoices.*'],
                ['ledger.purchases', 'কেনার খাতা', 'list', 'bg-blue-500', 'purchases.view', 'ledger.purchases'],
                ['expenses.index', 'খরচের খাতা', 'wallet', 'bg-red-500', 'expenses.view', 'expenses.*'],
                ['incomes.index', 'অন্যান্য আয়', 'gift', 'bg-lime-600', 'incomes.view', 'incomes.*'],
            ]],
            ['ব্যবসা', [
                ['reports.index', 'ব্যবসার রিপোর্ট', 'chart', 'bg-violet-500', 'reports.view', 'reports.*'],
                ['store.manage', 'অনলাইন শপ', 'store', 'bg-pink-500', 'online_shop.view', 'store.*'],
                ['sms.index', 'এসএমএস মার্কেটিং', 'chat', 'bg-cyan-600', 'sms.view', 'sms.*'],
                ['topup.index', 'টপ-আপ', 'phone', 'bg-fuchsia-500', 'topup.view', 'topup.*'],
                ['expiry.index', 'মেয়াদোত্তীর্ণ ও ওয়ারেন্টি', 'clock', 'bg-yellow-600', 'products.view', 'expiry.*|warranty.*'],
            ]],
            ['অন্যান্য', [
                ['staff.index', 'ইউজার ও রোল', 'shield', 'bg-slate-600', 'users.view', 'staff.*|roles.*'],
                ['settings.printer', 'প্রিন্টার সেটিং', 'printer', 'bg-stone-500', 'settings.view', 'settings.printer'],
                ['settings.appearance', 'ফন্ট ও রং', 'palette', 'bg-purple-500', 'settings.view', 'settings.appearance'],
                ['settings.index', 'সেটিংস', 'cog', 'bg-gray-600', 'settings.view', 'settings.index'],
                ['billing.index', 'প্যাকেজ ও বিল', 'card', 'bg-blue-700', 'settings.view', 'billing.*'],
                ['training.index', 'অ্যাপ ট্রেনিং', 'play', 'bg-red-600', null, 'training.*'],
                ['recycle.index', 'রিসাইকেল বিন', 'trash', 'bg-zinc-500', 'recycle_bin.view', 'recycle.*'],
            ]],
        ];
        $user = auth()->user();
        foreach ($g as &$group) {
            $group[1] = array_values(array_filter($group[1], fn ($i) => Route::has($i[0]) && (! $i[4] || $user?->canDo($i[4]))));
        }

        return array_values(array_filter($g, fn ($group) => count($group[1]) > 0));
    }

    public static function adminItems(): array
    {
        return array_values(array_filter([
            ['admin.dashboard', 'ড্যাশবোর্ড', 'home', 'bg-sky-500', 'admin.dashboard'],
            ['admin.shops.index', 'দোকানসমূহ', 'store', 'bg-emerald-500', 'admin.shops.*'],
            ['admin.plans.index', 'প্যাকেজ', 'card', 'bg-blue-600', 'admin.plans.*'],
            ['admin.payments.index', 'পেমেন্ট ও টপ-আপ', 'wallet', 'bg-amber-500', 'admin.payments.*'],
            ['admin.sms.index', 'এসএমএস গেটওয়ে', 'chat', 'bg-cyan-600', 'admin.sms.*'],
            ['admin.gateway.index', 'পেমেন্ট গেটওয়ে', 'key', 'bg-violet-500', 'admin.gateway.*'],
            ['admin.settings.index', 'গ্লোবাল সেটিং ও লগইন', 'cog', 'bg-gray-600', 'admin.settings.*'],
            ['admin.appearance', 'ফন্ট ও রং', 'palette', 'bg-purple-500', 'admin.appearance*'],
            ['admin.training.index', 'ট্রেনিং ভিডিও', 'play', 'bg-red-600', 'admin.training.*'],
        ], fn ($i) => Route::has($i[0])));
    }
}
