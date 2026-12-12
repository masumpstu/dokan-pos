@extends('layouts.app')
@section('title', __('ফ্রড চেক'))
@section('content')
<x-page-header :title="__('ফ্রড চেক')" :subtitle="__('মোবাইল নম্বর দিয়ে কাস্টমারের অর্ডার হিস্টোরি দেখুন')"/>
@include('store._nav')
<form class="card card-pad mb-4 flex gap-2"><input class="input" name="phone" value="{{ request('phone') }}" placeholder="01XXXXXXXXX" required inputmode="tel"><button class="btn btn-dark">{{ __('চেক করুন') }}</button></form>
@if($result)
<div class="grid md:grid-cols-3 gap-3 mb-4">
    <div class="card card-pad"><div class="muted text-sm">{{ __('সফল ডেলিভারি হার') }}</div><div class="text-3xl font-bold {{ ($result['success_rate'] ?? 100) < 60 ? 'text-due' : 'text-income' }}">{{ $result['success_rate'] === null ? '—' : num($result['success_rate']).'%' }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('এই দোকানে') }}</div>@forelse($result['here'] as $st => $c)<span class="badge badge-gray mr-1">{{ __(\App\Models\OnlineOrder::STATUS[$st] ?? $st) }} {{ num($c) }}</span>@empty —@endforelse</div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('প্ল্যাটফর্মের সব দোকানে') }} ({{ num($result['shops']) }})</div>@forelse($result['all'] as $st => $c)<span class="badge badge-gray mr-1">{{ __(\App\Models\OnlineOrder::STATUS[$st] ?? $st) }} {{ num($c) }}</span>@empty —@endforelse</div>
</div>
<div class="card"><table class="tbl"><tbody>@foreach($orders as $o)<tr><td><a class="text-primary" href="{{ route('store.orders.show', $o) }}">{{ $o->number }}</a></td><td>{{ bdate($o->created_at) }}</td><td>{{ taka($o->total) }}</td><td><span class="badge {{ $o->statusBadge() }}">{{ __(\App\Models\OnlineOrder::STATUS[$o->status]) }}</span></td></tr>@endforeach</tbody></table></div>
@endif
@endsection
