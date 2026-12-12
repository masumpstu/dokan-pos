@extends('layouts.app')
@section('title', __('নোটিফিকেশন'))
@section('content')
<x-page-header :title="__('নোটিফিকেশন')"><form method="post" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-light">{{ __('সব পড়া হয়েছে') }}</button></form></x-page-header>
<div class="pill-tabs mb-3">@foreach(['' => 'সব', 'low_stock' => 'কম স্টক', 'expiry' => 'মেয়াদ', 'due' => 'বাকি', 'online_order' => 'অনলাইন অর্ডার', 'payment' => 'পেমেন্ট'] as $k => $l)<a href="{{ route('notifications.index', ['type' => $k]) }}" class="{{ request('type', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
<div class="card divide-y" style="--tw-divide-opacity:1">
@php($icons = ['low_stock' => ['layers', 'bg-amber-500'], 'expiry' => ['clock', 'bg-yellow-600'], 'due' => ['book', 'bg-rose-500'], 'online_order' => ['store', 'bg-pink-500'], 'payment' => ['card', 'bg-blue-600'], 'system' => ['bell', 'bg-gray-500']])
@forelse($items as $n)
    <a href="{{ route('notifications.open', $n) }}" class="flex gap-3 p-4 hover:bg-black/5 {{ $n->read_at ? 'opacity-60' : '' }}" style="border-color:var(--line)">
        <span class="ico {{ $icons[$n->type][1] ?? 'bg-gray-500' }}"><x-icon :name="$icons[$n->type][0] ?? 'bell'" class="w-4 h-4"/></span>
        <div class="flex-1"><div class="font-semibold">{{ $n->title }} @unless($n->read_at)<span class="inline-block w-2 h-2 rounded-full bg-rose-500"></span>@endunless</div><div class="text-sm muted">{{ $n->body }}</div></div>
        <div class="text-xs muted whitespace-nowrap">{{ bdate($n->created_at) }}</div>
    </a>
@empty <x-empty icon="bell" :text="__('কোনো নোটিফিকেশন নেই')"/> @endforelse
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
