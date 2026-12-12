@extends('layouts.app')
@section('title', $order->number)
@section('content')
<x-page-header :title="__('অর্ডার').' '.$order->number" :subtitle="bdate($order->created_at)" :back="route('store.orders')">
    @if($order->invoice)<a class="btn btn-light" href="{{ route('invoices.show', $order->invoice) }}">{{ __('ইনভয়েস') }} {{ $order->invoice->number }}</a>
    <a class="btn btn-light" target="_blank" href="{{ route('invoices.print', [$order->invoice, 'size' => 'a4', 'auto' => 1]) }}"><x-icon name="printer" class="w-4 h-4"/></a>@endif
</x-page-header>
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-4">
    <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('দাম') }}</th><th class="text-right">{{ __('মোট') }}</th></tr></thead><tbody>
    @foreach($order->items as $i)<tr><td>{{ $i->name }}</td><td class="text-right">{{ qty($i->qty) }}</td><td class="text-right">{{ taka($i->price) }}</td><td class="text-right">{{ taka($i->total) }}</td></tr>@endforeach
    <tr><td colspan="3" class="text-right">{{ __('সাবটোটাল') }}</td><td class="text-right">{{ taka($order->subtotal) }}</td></tr>
    @if($order->discount > 0)<tr><td colspan="3" class="text-right">{{ __('ছাড়') }} ({{ $order->promo_code }})</td><td class="text-right">-{{ taka($order->discount) }}</td></tr>@endif
    <tr><td colspan="3" class="text-right">{{ __('ডেলিভারি চার্জ') }}</td><td class="text-right">{{ taka($order->delivery_charge) }}</td></tr>
    <tr class="font-bold"><td colspan="3" class="text-right">{{ __('মোট') }}</td><td class="text-right">{{ taka($order->total) }}</td></tr></tbody></table></div>
    <div class="card card-pad grid sm:grid-cols-2 gap-3 text-sm">
        <div><div class="muted">{{ __('কাস্টমার') }}</div><div class="font-semibold">{{ $order->customer_name }}</div><a href="tel:{{ $order->phone }}" class="text-primary">{{ num($order->phone) }}</a></div>
        <div><div class="muted">{{ __('ঠিকানা') }}</div><div>{{ $order->address }}</div><div class="text-xs muted">{{ $order->area === 'inside' ? __('শহরের ভেতরে') : __('শহরের বাইরে') }}</div></div>
        <div><div class="muted">{{ __('পেমেন্ট') }}</div><div>{{ $order->payment_method === 'cod' ? __('ক্যাশ অন ডেলিভারি') : __('অনলাইন') }} — <b>{{ $order->payment_status === 'paid' ? __('পরিশোধিত') : __('অপরিশোধিত') }}</b></div></div>
        @if($order->note)<div><div class="muted">{{ __('নোট') }}</div><div>{{ $order->note }}</div></div>@endif
    </div>
</div>
<div class="space-y-4">
    <form method="post" action="{{ route('store.orders.update', $order) }}" class="card card-pad space-y-2">@csrf @method('put')
        <h3 class="font-bold">{{ __('অবস্থা') }} <span class="badge {{ $order->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$order->status]) }}</span></h3>
        <select class="input" name="status">@foreach(\App\Models\OnlineOrder::STATUS as $k => $l)<option value="{{ $k }}" @selected($order->status === $k)>{{ __($l) }}</option>@endforeach</select>
        <input class="input" name="tracking_code" value="{{ $order->tracking_code }}" placeholder="{{ __('ট্র্যাকিং কোড') }}">
        <button class="btn btn-dark w-full">{{ __('আপডেট') }}</button>
        <p class="text-xs muted">{{ __('কনফার্ম করলে বিক্রির ইনভয়েস তৈরি হয় ও স্টক কমে; ডেলিভারি হলে টাকা ক্যাশবক্সে যায়; বাতিল/ফেরতে সব আগের অবস্থায় ফেরে।') }}</p>
    </form>
    <form method="post" action="{{ route('store.orders.courier', $order) }}" class="card card-pad space-y-2" x-data="{p:'{{ array_key_first($couriers) ?? 'steadfast' }}'}">@csrf
        <h3 class="font-bold">{{ __('কুরিয়ারে পাঠান') }}</h3>
        @if(!$couriers)<p class="text-sm muted">{{ __('সেটিংস থেকে Steadfast / Pathao / RedX এর API তথ্য দিন।') }}</p>@endif
        <select class="input" name="partner" x-model="p">@foreach(\App\Services\CourierService::PARTNERS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <div x-show="p==='pathao'" class="grid grid-cols-2 gap-2"><input class="input" name="city_id" placeholder="City ID"><input class="input" name="zone_id" placeholder="Zone ID"></div>
        <div x-show="p==='redx'"><input class="input" name="area_id" placeholder="Area ID"></div>
        <button class="btn btn-primary w-full" @disabled(!$couriers)><x-icon name="truck" class="w-4 h-4"/> {{ __('পাঠান') }}</button>
        @if($order->courier)<div class="text-xs muted">{{ ucfirst($order->courier) }} · {{ $order->tracking_code }}</div>@endif
    </form>
    <div class="card card-pad space-y-1 text-sm"><h3 class="font-bold">{{ __('ফ্রড চেক') }} — {{ num($order->phone) }}</h3>
        <div>{{ __('এই দোকানে') }}: @foreach($fraud['here'] as $st => $c)<span class="badge badge-gray">{{ __(\App\Models\OnlineOrder::STATUS[$st] ?? $st) }} {{ num($c) }}</span> @endforeach</div>
        <div>{{ __('সব দোকানে') }} ({{ num($fraud['shops']) }}): @foreach($fraud['all'] as $st => $c)<span class="badge badge-gray">{{ __(\App\Models\OnlineOrder::STATUS[$st] ?? $st) }} {{ num($c) }}</span> @endforeach</div>
        @if($fraud['success_rate'] !== null)<div>{{ __('সফল ডেলিভারি হার') }}: <b class="{{ $fraud['success_rate'] < 60 ? 'text-due' : 'text-income' }}">{{ num($fraud['success_rate']) }}%</b></div>@endif
    </div>
</div>
</div>
@endsection
