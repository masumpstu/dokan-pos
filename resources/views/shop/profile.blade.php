@extends('layouts.app')
@section('title', __('প্রোফাইল'))
@section('content')
<form method="post" action="{{ route('profile.update') }}" class="card card-pad max-w-xl space-y-3">@csrf @method('put')
    <h1 class="text-2xl font-bold">{{ __('প্রোফাইল ও পাসওয়ার্ড') }}</h1>
    <div><label class="label">{{ __('নাম') }}</label><input class="input" name="name" value="{{ auth()->user()->name }}" required></div>
    <div><label class="label">{{ __('মোবাইল') }}</label><input class="input" value="{{ auth()->user()->phone }}" disabled></div>
    <div><label class="label">{{ __('ইমেইল (ইমেইল দিয়ে লগইনের জন্য)') }}</label><input class="input" type="email" name="email" value="{{ auth()->user()->email }}"></div>
    <div class="grid grid-cols-2 gap-3"><div><label class="label">{{ __('নতুন পাসওয়ার্ড') }}</label><input class="input" type="password" name="password"></div>
    <div><label class="label">{{ __('আবার দিন') }}</label><input class="input" type="password" name="password_confirmation"></div></div>
    <button class="btn btn-dark">{{ __('সেভ করুন') }}</button>
</form>
@endsection
