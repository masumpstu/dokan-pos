@extends('storefront.layout')
@section('title', __('অর্ডার').' '.$order->number)
@section('content')
<div class="max-w-xl mx-auto card card-pad text-center space-y-3">
    <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 text-emerald-600 grid place-items-center text-4xl">✓</div>
    <h1 class="text-2xl font-bold">{{ __('অর্ডার সফল হয়েছে!') }}</h1>
    <p>{{ __('অর্ডার নং') }}: <b>{{ $order->number }}</b> · {{ __('অবস্থা') }}: <span class="badge {{ $order->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$order->status]) }}</span></p>
    <p class="muted">{{ __('শীঘ্রই আমরা আপনাকে ফোন করে অর্ডার কনফার্ম করবো।') }}</p>
    <table class="tbl text-left"><tbody>@foreach($order->items as $i)<tr><td>{{ $i->name }} × {{ qty($i->qty) }}</td><td class="text-right">{{ taka($i->total) }}</td></tr>@endforeach
    <tr><td>{{ __('ডেলিভারি') }}</td><td class="text-right">{{ taka($order->delivery_charge) }}</td></tr>@if($order->discount > 0)<tr><td>{{ __('ছাড়') }}</td><td class="text-right">-{{ taka($order->discount) }}</td></tr>@endif
    <tr class="font-bold"><td>{{ __('মোট') }}</td><td class="text-right">{{ taka($order->total) }}</td></tr></tbody></table>
    <a href="{{ store_url() }}" class="btn btn-dark">{{ __('আরও কেনাকাটা') }}</a>
</div>
@endsection
