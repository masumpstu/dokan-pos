@extends('layouts.app')
@section('title', __('প্যাকেজ'))
@section('content')
<x-page-header :title="__('সাবস্ক্রিপশন প্যাকেজ')"/>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
@foreach($plans->push(new \App\Models\Plan(['is_active' => true, 'online_shop' => true, 'duration_days' => 30])) as $p)
<form method="post" action="{{ $p->exists ? route('admin.plans.update', $p) : route('admin.plans.store') }}" class="card card-pad space-y-2">@csrf
    <h3 class="font-bold">{{ $p->exists ? $p->name : __('নতুন প্যাকেজ') }}</h3>
    <input class="input" name="name" value="{{ $p->name }}" placeholder="{{ __('নাম') }}" required>
    <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('দাম') }}</label><input class="input" name="price" value="{{ $p->price ?? 0 }}"></div><div><label class="label">{{ __('মেয়াদ (দিন)') }}</label><input class="input" name="duration_days" value="{{ $p->duration_days }}"></div>
    <div><label class="label">{{ __('সর্বোচ্চ পণ্য (০=আনলিমিটেড)') }}</label><input class="input" name="max_products" value="{{ $p->max_products ?? 0 }}"></div><div><label class="label">{{ __('সর্বোচ্চ ইউজার') }}</label><input class="input" name="max_users" value="{{ $p->max_users ?? 0 }}"></div>
    <div><label class="label">{{ __('ফ্রি এসএমএস') }}</label><input class="input" name="free_sms" value="{{ $p->free_sms ?? 0 }}"></div><div><label class="label">{{ __('ক্রম') }}</label><input class="input" name="sort" value="{{ $p->sort ?? 0 }}"></div></div>
    <label class="flex gap-2 items-center"><input type="checkbox" name="online_shop" value="1" @checked($p->online_shop)> {{ __('অনলাইন শপ') }}</label>
    <label class="flex gap-2 items-center"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($p->is_active)> {{ __('চালু') }}</label>
    <button class="btn btn-dark w-full">{{ __('সেভ') }}</button>
</form>
@endforeach
</div>
@endsection
