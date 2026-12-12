@extends('layouts.app')
@section('title', __('অনলাইন শপ'))
@section('content')
<x-page-header :title="__('অনলাইন শপ')"><a href="{{ $url }}" target="_blank" class="btn btn-dark"><x-icon name="globe" class="w-4 h-4"/> {{ __('শপ দেখুন') }}</a></x-page-header>
@include('store._nav')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <a href="{{ route('store.orders') }}" class="stat"><div class="muted text-sm">{{ __('চলমান অর্ডার') }}</div><div class="text-2xl font-bold text-purchase">{{ num($stats['active']) }}</div></a>
    <a href="{{ route('store.products', ['filter' => 'online']) }}" class="stat"><div class="muted text-sm">{{ __('অনলাইন পণ্য') }}</div><div class="text-2xl font-bold">{{ num($stats['products']) }}</div></a>
    <div class="stat"><div class="muted text-sm">{{ __('আয় (ডেলিভারড)') }}</div><div class="text-2xl font-bold text-income">{{ taka($stats['earnings'], 0) }}</div></div>
    <div class="stat"><div class="muted text-sm">{{ __('ভিজিট') }}</div><div class="text-2xl font-bold">{{ num($stats['visits']) }}</div><div class="text-xs muted">{{ __('আজ') }} {{ num($stats['today_visits']) }}</div></div>
</div>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="card card-pad text-center space-y-3">
        <h3 class="font-bold">{{ __('আপনার শপের লিংক') }}</h3>
        <div class="w-48 mx-auto bg-white p-2 rounded-xl">{!! $qr !!}</div>
        <div class="flex gap-2"><input class="input text-sm" value="{{ $url }}" readonly><button class="btn btn-dark" onclick="copyText('{{ $url }}', this)">{{ __('কপি') }}</button></div>
        <div class="flex gap-2 justify-center"><a class="btn btn-sm btn-light" target="_blank" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}">Facebook</a><a class="btn btn-sm btn-light" target="_blank" href="https://wa.me/?text={{ urlencode(shop()->name.' — '.$url) }}">WhatsApp</a></div>
    </div>
    <div class="card lg:col-span-2"><div class="p-4 flex justify-between"><h3 class="font-bold">{{ __('সাম্প্রতিক অর্ডার') }}</h3><a href="{{ route('store.orders') }}" class="text-sm text-primary">{{ __('সব') }} →</a></div>
        <table class="tbl"><tbody>@forelse($recent as $o)<tr><td><a class="font-semibold hover:underline" href="{{ route('store.orders.show', $o) }}">{{ $o->number }}</a><div class="text-xs muted">{{ bdate($o->created_at) }}</div></td><td>{{ $o->customer_name }}<div class="text-xs muted">{{ num($o->phone) }}</div></td><td class="text-right font-semibold">{{ taka($o->total) }}</td><td><span class="badge {{ $o->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$o->status]) }}</span></td></tr>
        @empty<tr><td><x-empty icon="store" :text="__('এখনো কোনো অর্ডার নেই। শপের লিংক শেয়ার করুন!')"/></td></tr>@endforelse</tbody></table></div>
</div>
@endsection
