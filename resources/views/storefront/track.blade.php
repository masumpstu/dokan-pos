@extends('storefront.layout')
@section('title', __('অর্ডার ট্র্যাক'))
@section('content')
<div class="max-w-xl mx-auto space-y-4">
<form class="card card-pad space-y-2"><h1 class="text-xl font-bold">{{ __('অর্ডার ট্র্যাক করুন') }}</h1><input class="input" name="number" value="{{ request('number') }}" placeholder="{{ __('অর্ডার নং') }}" required><input class="input" name="phone" value="{{ request('phone') }}" placeholder="{{ __('মোবাইল নম্বর') }}" required><button class="btn btn-dark w-full">{{ __('দেখুন') }}</button></form>
@if(request('number'))
    @if($order)<div class="card card-pad"><div class="flex justify-between"><b>{{ $order->number }}</b><span class="badge {{ $order->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$order->status]) }}</span></div>
        <div class="text-sm muted mt-1">{{ bdate($order->created_at) }} · {{ taka($order->total) }}</div>@if($order->tracking_code)<div class="text-sm mt-1">{{ ucfirst($order->courier) }}: {{ $order->tracking_code }}</div>@endif</div>
    @else<div class="card card-pad text-due">{{ __('অর্ডার পাওয়া যায়নি') }}</div>@endif
@endif
</div>
@endsection
