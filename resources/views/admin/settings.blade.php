@extends('layouts.app')
@section('title', __('গ্লোবাল সেটিং'))
@section('content')
<x-page-header :title="__('গ্লোবাল সেটিং ও লগইন পদ্ধতি')">
    <form method="post" action="{{ route('admin.settings.migrate') }}" data-confirm="{{ __('নতুন ভার্সন আপলোডের পর ডাটাবেস আপডেট করবেন?') }}">@csrf<button class="btn btn-light">{{ __('ডাটাবেস আপডেট') }}</button></form>
    <form method="post" action="{{ route('admin.settings.cache') }}">@csrf<button class="btn btn-light">{{ __('ক্যাশ পরিষ্কার') }}</button></form></x-page-header>
<form method="post" action="{{ route('admin.settings.save') }}" class="grid lg:grid-cols-2 gap-4">@csrf
<div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('সাধারণ') }}</h3>
    <div><label class="label">{{ __('সফটওয়্যারের নাম') }}</label><input class="input" name="site_name" value="{{ $s['site_name'] }}" required></div>
    <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('সাপোর্ট WhatsApp') }}</label><input class="input" name="support_whatsapp" value="{{ $s['support_whatsapp'] }}"></div><div><label class="label">{{ __('সাপোর্ট ফোন') }}</label><input class="input" name="support_phone" value="{{ $s['support_phone'] }}"></div>
    <div><label class="label">{{ __('ফ্রি ট্রায়াল (দিন)') }}</label><input class="input" name="trial_days" value="{{ $s['trial_days'] }}"></div><div><label class="label">{{ __('প্রতি এসএমএস দাম (৳)') }}</label><input class="input" name="sms_price" value="{{ $s['sms_price'] }}"></div></div>
    <div><label class="label">{{ __('ম্যানুয়াল পেমেন্ট নির্দেশনা') }}</label><textarea class="input" rows="3" name="manual_payment_info">{{ $s['manual_payment_info'] }}</textarea></div>
</div>
<div class="space-y-4">
<div class="card card-pad space-y-2"><h3 class="font-bold">{{ __('লগইন ও রেজিস্ট্রেশন') }}</h3>
    @foreach(['login_password' => 'মোবাইল/ইমেইল + পাসওয়ার্ড দিয়ে লগইন', 'login_email' => 'ইমেইল দিয়ে লগইন চালু', 'login_otp' => 'ওটিপি (SMS) দিয়ে লগইন চালু', 'login_email_otp' => 'ওটিপি (ইমেইল) দিয়ে লগইন চালু', 'allow_registration' => 'নতুন দোকান রেজিস্ট্রেশন চালু', 'register_otp' => 'রেজিস্ট্রেশনে মোবাইল ওটিপি যাচাই বাধ্যতামূলক'] as $k => $l)
        <label class="flex items-center justify-between gap-3 p-2 rounded-xl hover:bg-black/5"><span>{{ __($l) }}</span><input type="checkbox" class="w-5 h-5" name="{{ $k }}" value="1" @checked($s[$k] === '1')></label>@endforeach
    <p class="text-xs muted">{{ __('অন্তত একটি লগইন পদ্ধতি চালু রাখতে হবে। ওটিপির জন্য এসএমএস গেটওয়ে সেট করুন।') }}</p></div>
<div class="card card-pad space-y-2"><h3 class="font-bold">{{ __('ইমেইল (SMTP) — ইমেইল ওটিপি ও পাসওয়ার্ড রিসেটের জন্য') }}</h3>
    <div class="grid grid-cols-2 gap-2"><div><label class="label">SMTP host</label><input class="input" name="mail_host" value="{{ $s['mail_host'] }}" placeholder="mail.yourdomain.com"></div>
    <div><label class="label">Port</label><input class="input" name="mail_port" value="{{ $s['mail_port'] }}"></div>
    <div><label class="label">Username</label><input class="input" name="mail_username" value="{{ $s['mail_username'] }}"></div>
    <div><label class="label">Password</label><input class="input" type="password" name="mail_password" placeholder="{{ $s['mail_password'] ? '•••••• '.__('সেভ করা আছে') : '' }}"></div>
    <div><label class="label">Encryption</label><select class="input" name="mail_encryption">@foreach(['tls', 'ssl', 'none'] as $e)<option @selected($s['mail_encryption'] === $e)>{{ $e }}</option>@endforeach</select></div>
    <div><label class="label">From</label><input class="input" name="mail_from" value="{{ $s['mail_from'] }}" placeholder="noreply@yourdomain.com"></div>
    <div class="col-span-2"><label class="label">{{ __('টেস্ট ইমেইল পাঠান (ঐচ্ছিক)') }}</label><input class="input" type="email" name="test_email"></div></div>
    <p class="text-xs muted">{{ __('cPanel → Email Accounts থেকে একটি ইমেইল তৈরি করে Connect Devices অংশের SMTP তথ্য দিন।') }}</p></div>
<div class="card card-pad space-y-2 text-sm"><h3 class="font-bold text-base">{{ __('Cron (অটোমেটিক কাজ)') }}</h3>
    <p>{{ __('cPanel → Cron Jobs → প্রতি মিনিটে') }}:</p><pre class="p-2 rounded-lg bg-gray-900 text-gray-100 text-xs overflow-x-auto">{{ $php }} {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1</pre>
    <p>{{ __('Cron না থাকলে বাইরের ফ্রি cron সার্ভিসে প্রতি মিনিটে এই URL দিন') }}:</p><input class="input text-xs" readonly value="{{ route('cron.run', $s['cron_token']) }}"></div>
<button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button></div>
</form>
@endsection
