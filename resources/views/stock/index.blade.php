@extends('layouts.app')
@section('title', __('স্টক'))
@section('content')
<x-page-header :title="__('স্টক')">
    <a href="{{ route('stock.history') }}" class="btn btn-light"><x-icon name="clock" class="w-4 h-4"/> {{ __('স্টক হিস্টোরি') }}</a>
    <a href="{{ route('stock.index', request()->query() + ['export' => 1]) }}" class="btn btn-light"><x-icon name="download" class="w-4 h-4"/> Excel</a>
</x-page-header>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad"><div class="muted text-sm">{{ __('মোট পণ্য') }}</div><div class="text-xl font-bold">{{ num($summary->c) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('মোট স্টক (ক্রয় মূল্যে)') }}</div><div class="text-xl font-bold text-income">{{ taka($summary->v) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('বিক্রয় মূল্যে') }}</div><div class="text-xl font-bold">{{ taka($summary->sv) }}</div></div>
    <a href="{{ route('stock.index', ['tab' => 'low']) }}" class="stat"><div class="muted text-sm">{{ __('কম স্টক') }}</div><div class="text-xl font-bold text-due">{{ num($lowCount) }}</div></a>
</div>
<form class="flex flex-wrap gap-2 mb-3 items-center">
    <div class="pill-tabs">@foreach(['' => 'সব', 'low' => 'কম স্টক', 'out' => 'স্টক শেষ'] as $k => $l)<a href="{{ route('stock.index', array_merge(request()->except('tab', 'page'), ['tab' => $k])) }}" class="{{ request('tab', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
    <input class="input w-56" name="q" value="{{ request('q') }}" placeholder="{{ __('খুঁজুন') }}"><input type="hidden" name="tab" value="{{ request('tab') }}">
    <select class="input w-auto" name="category" onchange="this.form.submit()"><option value="">{{ __('সব ক্যাটাগরি') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
</form>
<div class="card overflow-x-auto" x-data="{adj: null}">
<table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('স্টক') }}</th><th class="text-right">{{ __('রেট') }}</th><th class="text-right">{{ __('মোট মূল্য') }}</th><th></th></tr></thead><tbody>
@forelse($products as $p)
<tr><td><a href="{{ route('stock.history', ['product' => $p->id]) }}" class="font-semibold hover:underline">{{ $p->name }}</a><div class="text-xs muted">{{ $p->category?->name }}</div></td>
    <td class="text-right"><span class="{{ $p->stock <= 0 ? 'badge badge-red' : ($p->isLow() ? 'badge badge-amber' : 'font-semibold text-income') }}">{{ qty($p->stock) }} {{ $p->unit }}</span></td>
    <td class="text-right">{{ taka($p->purchase_price) }}</td><td class="text-right font-semibold">{{ taka($p->stockValue()) }}</td>
    <td class="text-right">@if(can_do('stock.edit'))<button class="btn btn-sm btn-light" @click="adj = {id: {{ $p->id }}, name: @js($p->name), stock: {{ (float) $p->stock }}, variants: @js($p->has_variants ? $p->variants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'stock' => (float) $v->stock]) : [])}">{{ __('অ্যাডজাস্ট') }}</button>@endif</td></tr>
@empty <tr><td colspan="5"><x-empty/></td></tr> @endforelse
</tbody></table>
<template x-if="adj"><div class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="adj=null">
<form method="post" action="{{ route('stock.adjust') }}" class="card card-pad w-full max-w-md space-y-3">@csrf
    <h3 class="font-bold text-lg" x-text="adj.name"></h3><input type="hidden" name="product_id" :value="adj.id">
    <div class="muted text-sm">{{ __('বর্তমান স্টক') }}: <b x-text="bn(adj.stock)"></b></div>
    <template x-if="adj.variants.length"><select class="input" name="variant_id" required><template x-for="v in adj.variants"><option :value="v.id" x-text="v.name + ' (' + bn(v.stock) + ')'"></option></template></select></template>
    <div class="pill-tabs" x-data="{d:'in'}"><input type="hidden" name="direction" :value="d">
        <button type="button" :class="d==='in'&&'active'" @click="d='in'">{{ __('যোগ (+)') }}</button><button type="button" :class="d==='out'&&'active'" @click="d='out'">{{ __('বাদ (−)') }}</button><button type="button" :class="d==='set'&&'active'" @click="d='set'">{{ __('সঠিক সংখ্যা') }}</button></div>
    <input class="input" name="qty" inputmode="decimal" required placeholder="{{ __('পরিমাণ') }}">
    <select class="input" name="type"><option value="">{{ __('সাধারণ সমন্বয়') }}</option><option value="damage">{{ __('নষ্ট / হারানো') }}</option></select>
    <input class="input" name="reason" required placeholder="{{ __('কারণ (যেমন: গণনায় পার্থক্য)') }}">
    <div class="flex gap-2"><button class="btn btn-dark flex-1">{{ __('সেভ') }}</button><button type="button" class="btn btn-light" @click="adj=null">{{ __('বাতিল') }}</button></div>
</form></div></template>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
