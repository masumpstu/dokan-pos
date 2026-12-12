@extends('storefront.layout')
@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 150))
@section('og_image', $product->image ? upload_url($product->image) : '')
@section('content')
<div class="grid md:grid-cols-2 gap-6" x-data="{v: null, qty: 1, variants: @js($product->variants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'price' => (float) $v->sale_price, 'stock' => (float) $v->stock])), base: {{ $product->storePrice() }},
    get price(){ const x = this.variants.find(i => i.id === this.v); return x ? x.price : this.base }}">
    <img src="{{ $product->imageUrl() }}" class="w-full aspect-square object-cover rounded-[var(--radius)] card" alt="{{ $product->name }}">
    <div class="space-y-4">
        <div class="text-sm muted">{{ $product->category?->name }}</div>
        <h1 class="text-2xl md:text-3xl font-bold">{{ $product->name }}</h1>
        <div class="text-3xl font-bold" style="color:var(--primary)" x-text="taka(price, 0)"></div>
        @if($product->has_variants)<div><div class="label">{{ __('বাছাই করুন') }}</div><div class="flex flex-wrap gap-2"><template x-for="x in variants" :key="x.id">
            <button class="px-3 py-1.5 rounded-xl border" style="border-color:var(--line)" :class="v===x.id && 'bg-gray-900 text-white'" :disabled="x.stock<=0" @click="v=x.id"><span x-text="x.name"></span></button></template></div></div>@endif
        @if($product->track_stock && $product->stock <= 0)<div class="badge badge-red">{{ __('স্টক নেই') }}</div>@else
        <div class="flex gap-2 items-center"><button class="w-10 h-10 rounded-xl border" style="border-color:var(--line)" @click="qty=Math.max(1,qty-1)">−</button><span class="w-10 text-center font-bold" x-text="bn(qty)"></span><button class="w-10 h-10 rounded-xl border" style="border-color:var(--line)" @click="qty++">+</button></div>
        <div class="flex gap-2"><button class="btn btn-dark flex-1 py-3" :disabled="variants.length && !v" @click="add({{ $product->id }}, v, qty)">{{ __('কার্টে যোগ করুন') }}</button>
            <button class="btn btn-primary flex-1 py-3" :disabled="variants.length && !v" @click="add({{ $product->id }}, v, qty); location.href='{{ store_url('cart') }}'">{{ __('এখনই কিনুন') }}</button></div>@endif
        @if($product->warranty_days)<div class="text-sm">🛡 {{ num($product->warranty_days) }} {{ __('দিনের ওয়ারেন্টি') }}</div>@endif
        @if($product->description)<div class="prose max-w-none whitespace-pre-line">{{ $product->description }}</div>@endif
    </div>
</div>
@if($related->count())<h2 class="text-xl font-bold mt-10 mb-3">{{ __('আরও দেখুন') }}</h2><div class="grid grid-cols-2 md:grid-cols-4 gap-3">@foreach($related as $p)@include('storefront._card')@endforeach</div>@endif
@endsection
