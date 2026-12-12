@extends('layouts.app')
@section('title', __('সেটিংস'))
@section('content')
<x-page-header :title="__('দোকানের সেটিংস')">
    <a href="{{ route('settings.appearance') }}" class="btn btn-light"><x-icon name="palette" class="w-4 h-4"/> {{ __('ফন্ট ও রং') }}</a>
    <a href="{{ route('settings.printer') }}" class="btn btn-light"><x-icon name="printer" class="w-4 h-4"/> {{ __('প্রিন্টার') }}</a>
</x-page-header>
<form method="post" enctype="multipart/form-data" action="{{ route('settings.save') }}" class="grid lg:grid-cols-2 gap-4">@csrf
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('দোকানের প্রোফাইল') }}</h3>
        <div class="flex items-center gap-3">@if($shop->logo)<img src="{{ upload_url($shop->logo) }}" class="w-16 h-16 rounded-xl object-cover" alt="">@endif
            <div><label class="label">{{ __('লোগো') }}</label><input type="file" name="logo" accept="image/*" class="text-sm">
            <label class="flex items-center gap-2 text-sm mt-1"><input type="checkbox" name="auto_theme" value="1" checked> {{ __('লোগোর রং থেকে থিম তৈরি করুন') }}</label></div></div>
        <div><label class="label">{{ __('দোকানের নাম') }}</label><input class="input" name="name" value="{{ $shop->name }}" required></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('মোবাইল') }}</label><input class="input" name="phone" value="{{ $shop->phone }}"></div><div><label class="label">{{ __('ইমেইল') }}</label><input class="input" name="email" value="{{ $shop->email }}"></div></div>
        <div><label class="label">{{ __('ঠিকানা') }}</label><input class="input" name="address" value="{{ $shop->address }}"></div>
        <div><label class="label">{{ __('ব্যবসার ধরন') }}</label><input class="input" name="business_type" value="{{ $shop->business_type }}"></div>
    </div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('ব্যবসার সেটিং') }}</h3>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('মুদ্রা চিহ্ন') }}</label><input class="input" name="currency" value="{{ $s['currency'] }}" required></div>
        <div><label class="label">{{ __('ভ্যাট % (ডিফল্ট)') }}</label><input class="input" name="vat_percent" value="{{ $s['vat_percent'] }}"></div>
        <div><label class="label">{{ __('বিক্রির ইনভয়েস প্রিফিক্স') }}</label><input class="input" name="invoice_prefix" value="{{ $s['invoice_prefix'] }}" required></div>
        <div><label class="label">{{ __('কেনার ইনভয়েস প্রিফিক্স') }}</label><input class="input" name="purchase_prefix" value="{{ $s['purchase_prefix'] }}" required></div></div>
        <div><label class="label">{{ __('ভাষা') }}</label><select class="input" name="language"><option value="bn" @selected($s['language'] === 'bn')>বাংলা</option><option value="en" @selected($s['language'] === 'en')>English</option></select></div>
        <label class="flex items-center gap-2"><input type="checkbox" name="allow_negative_stock" value="1" @checked($s['allow_negative_stock'] === '1')> {{ __('স্টক না থাকলেও বিক্রি করতে দিন') }}</label>
        <div class="p-3 rounded-xl text-sm" style="background:color-mix(in srgb,var(--primary) 7%,transparent)">
            {{ __('প্যাকেজ') }}: <b>{{ $shop->plan?->name ?? '—' }}</b> · {{ __('মেয়াদ') }}: <b>{{ bdate($shop->plan_expires_at, false) }}</b> · {{ __('এসএমএস') }}: <b>{{ num($shop->sms_balance) }}</b>
            <a class="text-primary ml-1" href="{{ route('billing.index') }}">{{ __('রিনিউ') }} →</a></div>
        <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
    </div>
</form>
@endsection
