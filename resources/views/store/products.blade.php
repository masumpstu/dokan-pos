@extends('layouts.app')
@section('title', __('অনলাইন পণ্য'))
@section('content')
<x-page-header :title="__('অনলাইন পণ্য বাছাই')"/>
@include('store._nav')
<form class="flex flex-wrap gap-2 mb-3"><div class="pill-tabs">@foreach(['' => 'সব', 'online' => 'অনলাইনে আছে', 'featured' => 'ফিচার্ড'] as $k => $l)<a href="{{ route('store.products', ['filter' => $k]) }}" class="{{ request('filter', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
<input class="input w-56" name="q" value="{{ request('q') }}" placeholder="{{ __('খুঁজুন') }}"><input type="hidden" name="filter" value="{{ request('filter') }}"></form>
<form method="post" action="{{ route('store.products.bulk') }}" x-data="{ids:[]}">@csrf
<div class="flex gap-2 mb-2" x-show="ids.length" x-cloak><template x-for="i in ids"><input type="hidden" name="ids[]" :value="i"></template>
@foreach(['online' => 'অনলাইনে দিন', 'offline' => 'অনলাইন থেকে সরান', 'feature' => 'ফিচার্ড করুন', 'unfeature' => 'ফিচার্ড সরান'] as $a => $l)<button name="action" value="{{ $a }}" class="btn btn-sm btn-light">{{ __($l) }}</button>@endforeach</div>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
@foreach($products as $p)
<div class="card p-3 flex gap-3 items-center" x-data="{on: {{ $p->is_online ? 'true' : 'false' }}, f: {{ $p->is_featured ? 'true' : 'false' }},
     async t(field){ const r = await fetch('{{ route('store.products.toggle', $p) }}', {method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}','Accept':'application/json','Content-Type':'application/json'}, body: JSON.stringify({field})}); const j = await r.json(); if (field==='is_online') this.on = j.is_online; else this.f = j.is_featured }}">
    <input type="checkbox" value="{{ $p->id }}" x-model="ids">
    <img src="{{ $p->imageUrl() }}" class="w-14 h-14 rounded-lg object-cover" alt="">
    <div class="flex-1 min-w-0"><div class="font-semibold truncate">{{ $p->name }}</div><div class="text-sm muted">{{ taka($p->storePrice()) }} · {{ __('স্টক') }} {{ qty($p->stock) }}</div>
        <div class="flex gap-2 mt-1"><button type="button" class="badge" :class="on ? 'badge-green' : 'badge-gray'" @click="t('is_online')" x-text="on ? '{{ __('অনলাইনে') }}' : '{{ __('অফলাইন') }}'"></button>
        <button type="button" class="badge" :class="f ? 'badge-amber' : 'badge-gray'" @click="t('is_featured')">★ {{ __('ফিচার্ড') }}</button></div></div>
</div>
@endforeach
</div></form>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
