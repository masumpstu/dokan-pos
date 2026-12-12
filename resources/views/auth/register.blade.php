@extends('layouts.guest')
@section('title', __('রেজিস্ট্রেশন'))
@section('content')
<div class="card card-pad">
    <h2 class="text-2xl font-bold mb-1">{{ __('নতুন দোকান খুলুন') }}</h2>
    <p class="muted mb-4">{{ __('মাত্র ১ মিনিটে আপনার দোকানের হিসাব শুরু করুন') }}</p>
    <form method="post" action="{{ route('register.store') }}" class="space-y-3">@csrf
        <div><label class="label">{{ __('আপনার নাম') }}</label><input class="input" name="name" value="{{ old('name') }}" required></div>
        <div><label class="label">{{ __('দোকানের নাম') }}</label><input class="input" name="shop_name" value="{{ old('shop_name') }}" required></div>
        <div><label class="label">{{ __('ব্যবসার ধরন') }}</label>
            <select class="input" name="business_type">
                @foreach(['মুদি দোকান','ফার্মেসি','কাপড়ের দোকান','ইলেকট্রনিক্স','মোবাইল ও এক্সেসরিজ','হার্ডওয়্যার','কসমেটিকস','লাইব্রেরি ও স্টেশনারি','পাইকারি','রেস্টুরেন্ট','অন্যান্য'] as $b)
                    <option @selected(old('business_type') === $b)>{{ __($b) }}</option>
                @endforeach
            </select></div>
        <div><label class="label">{{ __('মোবাইল নম্বর') }}</label><input class="input" name="phone" inputmode="tel" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX"></div>
        @if($emailOn)<div><label class="label">{{ __('ইমেইল (ঐচ্ছিক)') }}</label><input class="input" type="email" name="email" value="{{ old('email') }}"></div>@endif
        <div class="grid grid-cols-2 gap-3">
            <div><label class="label">{{ __('পাসওয়ার্ড') }}</label><input class="input" type="password" name="password" required minlength="6"></div>
            <div><label class="label">{{ __('আবার দিন') }}</label><input class="input" type="password" name="password_confirmation" required></div>
        </div>
        <button class="btn btn-dark w-full">{{ $otpRequired ? __('ওটিপি পাঠান') : __('অ্যাকাউন্ট খুলুন') }}</button>
    </form>
    <p class="text-center mt-5 text-sm">{{ __('আগেই অ্যাকাউন্ট আছে?') }} <a href="{{ route('login') }}" class="font-bold text-primary">{{ __('লগইন') }}</a></p>
</div>
@endsection
