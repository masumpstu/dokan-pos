@extends('layouts.guest')
@section('title', __('পাসওয়ার্ড রিসেট'))
@section('content')
<div class="card card-pad">
    <h2 class="text-2xl font-bold mb-4">{{ __('পাসওয়ার্ড রিসেট') }}</h2>
    @if(session('reset_phone'))
        <form method="post" action="{{ route('password.forgot.store') }}" class="space-y-3">@csrf
            <div><label class="label">{{ __('কোড') }}</label><input class="input" name="code" inputmode="numeric" required></div>
            <div><label class="label">{{ __('নতুন পাসওয়ার্ড') }}</label><input class="input" type="password" name="password" required minlength="6"></div>
            <div><label class="label">{{ __('আবার দিন') }}</label><input class="input" type="password" name="password_confirmation" required></div>
            <button class="btn btn-dark w-full">{{ __('পাসওয়ার্ড বদলান') }}</button>
        </form>
    @else
        <form method="post" action="{{ route('password.forgot.store') }}" class="space-y-3">@csrf
            <div><label class="label">{{ \App\Support\Settings::platform('login_email') === '1' ? __('মোবাইল নম্বর বা ইমেইল') : __('মোবাইল নম্বর') }}</label><input class="input" name="phone" required></div>
            <button class="btn btn-dark w-full">{{ __('কোড পাঠান') }}</button>
        </form>
    @endif
    <p class="text-center mt-4 text-sm"><a class="text-primary" href="{{ route('login') }}">← {{ __('লগইনে ফিরুন') }}</a></p>
</div>
@endsection
