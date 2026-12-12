@extends('layouts.guest')
@section('title', __('লগইন'))
@section('content')
@php($tab = request('otp') || !$passwordOn ? 'otp' : 'password')
<div class="card card-pad" x-data="{tab:'{{ $tab }}'}">
    <h2 class="text-2xl font-bold mb-1">{{ __('লগইন করুন') }}</h2>
    <p class="muted mb-4">{{ __('আপনার দোকানের হিসাবে প্রবেশ করুন') }}</p>
    @if($passwordOn && $otpOn)
        <div class="pill-tabs mb-4">
            <button type="button" :class="tab==='password'&&'active'" @click="tab='password'">{{ __('পাসওয়ার্ড') }}</button>
            <button type="button" :class="tab==='otp'&&'active'" @click="tab='otp'">{{ $smsOtpOn ? __('ওটিপি (SMS)') : __('ওটিপি (ইমেইল)') }}</button>
        </div>
    @endif
    @if($passwordOn)
    <form method="post" action="{{ route('login.attempt') }}" x-show="tab==='password'" class="space-y-3">@csrf
        <div><label class="label">{{ $emailOn ? __('মোবাইল নম্বর বা ইমেইল') : __('মোবাইল নম্বর') }}</label>
            <input class="input" name="login" value="{{ old('login') }}" required autofocus inputmode="{{ $emailOn ? 'email' : 'tel' }}" placeholder="01XXXXXXXXX"></div>
        <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input class="input" type="password" name="password" required></div>
        <div class="flex justify-between items-center text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" checked> {{ __('মনে রাখুন') }}</label>
            <a href="{{ route('password.forgot') }}" class="text-primary">{{ __('পাসওয়ার্ড ভুলে গেছেন?') }}</a>
        </div>
        <button class="btn btn-dark w-full">{{ __('লগইন') }}</button>
    </form>
    @endif
    @if($otpOn)
    <div x-show="tab==='otp'" x-cloak>
        @if(session('otp_phone'))
            <form method="post" action="{{ route('login.otp.verify') }}" class="space-y-3">@csrf
                <p class="text-sm">{{ __('কোড পাঠানো হয়েছে') }}: <b>{{ str_contains(session('otp_phone'), '@') ? session('otp_phone') : num(session('otp_phone')) }}</b></p>
                <input class="input text-center text-2xl tracking-[.5em]" name="code" inputmode="numeric" maxlength="6" required autofocus>
                <button class="btn btn-dark w-full">{{ __('যাচাই করে লগইন') }}</button>
            </form>
            <form method="post" action="{{ route('login.otp.send') }}" class="mt-2 text-center">@csrf<input type="hidden" name="phone" value="{{ session('otp_phone') }}"><button class="text-sm text-primary">{{ __('আবার কোড পাঠান') }}</button></form>
        @else
            <form method="post" action="{{ route('login.otp.send') }}" class="space-y-3">@csrf
                <div><label class="label">{{ $smsOtpOn && $emailOtpOn ? __('মোবাইল নম্বর বা ইমেইল') : ($emailOtpOn ? __('ইমেইল') : __('মোবাইল নম্বর')) }}</label><input class="input" name="phone" value="{{ old('phone') }}" required placeholder="{{ $smsOtpOn ? '01XXXXXXXXX' : 'you@example.com' }}"></div>
                <button class="btn btn-dark w-full">{{ __('কোড পাঠান') }}</button>
                <p class="text-xs muted">{{ $emailOtpOn && $smsOtpOn ? __('মোবাইল দিলে এসএমএস-এ, ইমেইল দিলে ইমেইলে কোড যাবে।') : '' }}</p>
            </form>
        @endif
    </div>
    @endif
    @if(\App\Support\Settings::platform('allow_registration') === '1')
        <p class="text-center mt-5 text-sm">{{ __('অ্যাকাউন্ট নেই?') }} <a href="{{ route('register') }}" class="font-bold text-primary">{{ __('ফ্রি রেজিস্ট্রেশন') }}</a></p>
    @endif
</div>
@endsection
