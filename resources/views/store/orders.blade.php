@extends('layouts.app')
@section('title', __('অনলাইন অর্ডার'))
@section('content')
<x-page-header :title="__('অনলাইন অর্ডার')"/>
@include('store._nav')
<div class="flex flex-wrap gap-2 items-center mb-3">
<div class="pill-tabs"><a href="{{ route('store.orders') }}" class="{{ !request('status') ? 'active' : '' }}">{{ __('সব') }}</a>@foreach(\App\Models\OnlineOrder::STATUS as $k => $l)<a href="{{ route('store.orders', ['status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ __($l) }} @if($counts[$k] ?? 0)({{ num($counts[$k]) }})@endif</a>@endforeach</div>
<form><input class="input w-56" name="q" value="{{ request('q') }}" placeholder="{{ __('অর্ডার নং / মোবাইল / নাম') }}"></form></div>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('অর্ডার') }}</th><th>{{ __('কাস্টমার') }}</th><th class="text-right">{{ __('মোট') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('অবস্থা') }}</th></tr></thead><tbody>
@forelse($orders as $o)<tr><td><a class="font-semibold hover:underline" href="{{ route('store.orders.show', $o) }}">{{ $o->number }}</a><div class="text-xs muted">{{ bdate($o->created_at) }} · {{ num($o->items_count) }} {{ __('টি পণ্য') }}</div></td>
<td>{{ $o->customer_name }}<div class="text-xs muted">{{ num($o->phone) }}</div></td><td class="text-right font-semibold">{{ taka($o->total) }}</td>
<td><span class="badge {{ $o->payment_status === 'paid' ? 'badge-green' : 'badge-gray' }}">{{ $o->payment_method === 'cod' ? __('ক্যাশ অন ডেলিভারি') : __('অনলাইন') }} · {{ $o->payment_status === 'paid' ? __('পরিশোধিত') : __('বাকি') }}</span></td>
<td><span class="badge {{ $o->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$o->status]) }}</span></td></tr>
@empty<tr><td colspan="5"><x-empty icon="store"/></td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
