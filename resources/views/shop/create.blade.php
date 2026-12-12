@extends('layouts.guest')
@section('title', __('নতুন দোকান'))
@section('content')
<form method="post" action="{{ route('shop.store') }}" class="card card-pad space-y-3">@csrf
    <h2 class="text-2xl font-bold">{{ __('নতুন দোকান তৈরি করুন') }}</h2>
    <div><label class="label">{{ __('দোকানের নাম') }}</label><input class="input" name="name" required></div>
    <div><label class="label">{{ __('ব্যবসার ধরন') }}</label><input class="input" name="business_type"></div>
    <div><label class="label">{{ __('ঠিকানা') }}</label><input class="input" name="address"></div>
    <button class="btn btn-dark w-full">{{ __('তৈরি করুন') }}</button>
    @auth<a href="{{ route('dashboard') }}" class="block text-center text-sm text-primary">← {{ __('ফিরে যান') }}</a>@endauth
</form>
@endsection
