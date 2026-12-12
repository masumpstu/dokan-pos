@extends('layouts.app')
@section('title', $product->exists ? __('পণ্য এডিট') : __('নতুন পণ্য'))
@section('content')
<x-page-header :title="$product->exists ? __('পণ্য এডিট') : __('নতুন পণ্য যোগ করুন')" :back="route('products.index')"/>
@php
    $variants = old('variants', $product->exists ? $product->variants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'barcode' => $v->barcode, 'purchase_price' => (float) $v->purchase_price, 'sale_price' => (float) $v->sale_price, 'stock' => (float) $v->stock])->all() : []);
    $cats = $categories->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'children' => $c->children->map(fn($s) => ['id' => $s->id, 'name' => $s->name])])->values();
@endphp
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
      x-data="{variants: @js($variants), cats: @js($cats), cat: '{{ old('category_id', $product->category_id) }}', sub: '{{ old('subcategory_id', $product->subcategory_id) }}', preview: '{{ $product->image ? upload_url($product->image) : '' }}',
               get subs(){ return (this.cats.find(c => c.id == this.cat) || {children: []}).children },
               add(){ this.variants.push({name:'', barcode:'', purchase_price: document.getElementById('pp').value, sale_price: document.getElementById('sp').value, stock: 0}) }}"
      class="grid lg:grid-cols-3 gap-4">
    @csrf @if($product->exists) @method('put') @endif
    <div class="lg:col-span-2 space-y-4">
        <div class="card card-pad grid md:grid-cols-2 gap-3">
            <div class="md:col-span-2"><label class="label">{{ __('পণ্যের নাম') }} *</label><input class="input" name="name" value="{{ old('name', $product->name) }}" required autofocus></div>
            <div><label class="label">{{ __('ক্যাটাগরি') }}</label>
                <select class="input" name="category_id" x-model="cat"><option value="">—</option><template x-for="c in cats" :key="c.id"><option :value="c.id" x-text="c.name" :selected="c.id == cat"></option></template></select></div>
            <div><label class="label">{{ __('সাব-ক্যাটাগরি') }}</label>
                <select class="input" name="subcategory_id" x-model="sub"><option value="">—</option><template x-for="s in subs" :key="s.id"><option :value="s.id" x-text="s.name" :selected="s.id == sub"></option></template></select></div>
            <div><label class="label">{{ __('একক') }}</label><input class="input" name="unit" list="units" value="{{ old('unit', $product->unit) }}" required><datalist id="units">@foreach($units as $u)<option value="{{ $u }}">@endforeach</datalist></div>
            <div><label class="label">{{ __('বারকোড (খালি রাখলে অটো)') }}</label>
                <div class="flex gap-2"><input class="input" name="barcode" id="barcode" value="{{ old('barcode', $product->barcode) }}"><button type="button" class="btn btn-light" onclick="document.getElementById('barcode').value='2'+Date.now().toString().slice(-11)" title="{{ __('তৈরি করুন') }}"><x-icon name="barcode" class="w-4 h-4"/></button></div></div>
            <div><label class="label">{{ __('ক্রয় মূল্য') }} *</label><input class="input" id="pp" name="purchase_price" inputmode="decimal" value="{{ old('purchase_price', $product->purchase_price ?? 0) }}" required></div>
            <div><label class="label">{{ __('বিক্রয় মূল্য') }} *</label><input class="input" id="sp" name="sale_price" inputmode="decimal" value="{{ old('sale_price', $product->sale_price ?? 0) }}" required></div>
            <div><label class="label">{{ __('পাইকারি মূল্য') }}</label><input class="input" name="wholesale_price" inputmode="decimal" value="{{ old('wholesale_price', $product->wholesale_price) }}"></div>
            <div><label class="label">{{ __('ভ্যাট %') }}</label><input class="input" name="vat_percent" inputmode="decimal" value="{{ old('vat_percent', $product->vat_percent ?? 0) }}"></div>
            @unless($product->exists)
            <div x-show="!variants.length"><label class="label">{{ __('শুরুর স্টক') }}</label><input class="input" name="opening_stock" inputmode="decimal" value="{{ old('opening_stock', 0) }}"></div>
            @endunless
            <div><label class="label">{{ __('কম স্টক সতর্কতা') }}</label><input class="input" name="low_stock_alert" inputmode="decimal" value="{{ old('low_stock_alert', $product->low_stock_alert ?? 0) }}"></div>
            <div><label class="label">{{ __('মেয়াদ শেষের তারিখ') }}</label><input class="input" type="date" name="expiry_date" value="{{ old('expiry_date', $product->expiry_date?->toDateString()) }}"></div>
            <div><label class="label">{{ __('ওয়ারেন্টি (দিন)') }}</label><input class="input" type="number" name="warranty_days" value="{{ old('warranty_days', $product->warranty_days ?? 0) }}" min="0"></div>
            <div><label class="label">SKU</label><input class="input" name="sku" value="{{ old('sku', $product->sku) }}"></div>
            <div class="md:col-span-2"><label class="label">{{ __('বিবরণ (অনলাইন শপে দেখাবে)') }}</label><textarea class="input" rows="3" name="description">{{ old('description', $product->description) }}</textarea></div>
        </div>

        <div class="card card-pad">
            <div class="flex items-center justify-between mb-2"><h3 class="font-bold">{{ __('ভ্যারিয়েন্ট (সাইজ/রং)') }}</h3><button type="button" class="btn btn-sm btn-light" @click="add()">+ {{ __('ভ্যারিয়েন্ট') }}</button></div>
            <p class="text-sm muted mb-2" x-show="!variants.length">{{ __('একই পণ্যের আলাদা সাইজ বা রং থাকলে ভ্যারিয়েন্ট যোগ করুন।') }}</p>
            <div class="overflow-x-auto" x-show="variants.length"><table class="tbl"><thead><tr><th>{{ __('নাম') }}</th><th>{{ __('বারকোড') }}</th><th>{{ __('ক্রয়') }}</th><th>{{ __('বিক্রয়') }}</th>@unless($product->exists)<th>{{ __('স্টক') }}</th>@endunless<th></th></tr></thead><tbody>
                <template x-for="(v, i) in variants" :key="i"><tr>
                    <td><input type="hidden" :name="`variants[${i}][id]`" :value="v.id"><input class="input py-1" :name="`variants[${i}][name]`" x-model="v.name" placeholder="লাল / XL" required></td>
                    <td><input class="input py-1" :name="`variants[${i}][barcode]`" x-model="v.barcode"></td>
                    <td><input class="input py-1 w-24" :name="`variants[${i}][purchase_price]`" x-model="v.purchase_price"></td>
                    <td><input class="input py-1 w-24" :name="`variants[${i}][sale_price]`" x-model="v.sale_price"></td>
                    @unless($product->exists)<td><input class="input py-1 w-20" :name="`variants[${i}][stock]`" x-model="v.stock"></td>@endunless
                    <td><button type="button" class="text-rose-600" @click="variants.splice(i,1)">✕</button></td></tr></template>
            </tbody></table></div>
            @if($product->exists)<p class="text-xs muted mt-2">{{ __('ভ্যারিয়েন্টের স্টক বদলাতে স্টক পেইজ থেকে অ্যাডজাস্ট করুন।') }}</p>@endif
        </div>
    </div>
    <div class="space-y-4">
        <div class="card card-pad">
            <label class="label">{{ __('ছবি') }}</label>
            <div class="aspect-square rounded-xl border-2 border-dashed grid place-items-center overflow-hidden mb-2" style="border-color:var(--line)">
                <img x-show="preview" :src="preview" class="w-full h-full object-cover"><span x-show="!preview" class="muted text-sm">{{ __('আসল পণ্যের ছবি দিন') }}</span></div>
            <input type="file" name="image" accept="image/*" class="text-sm w-full" @change="preview = URL.createObjectURL($event.target.files[0])">
        </div>
        <div class="card card-pad space-y-2">
            <label class="flex items-center gap-2"><input type="hidden" name="track_stock" value="0"><input type="checkbox" name="track_stock" value="1" @checked(old('track_stock', $product->track_stock ?? true))> {{ __('স্টক হিসাব রাখুন') }}</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_online" value="1" @checked(old('is_online', $product->is_online))> {{ __('অনলাইন শপে দেখান') }}</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> {{ __('ফিচার্ড পণ্য') }}</label>
            <div><label class="label">{{ __('অনলাইন দাম (খালি = বিক্রয় মূল্য)') }}</label><input class="input" name="online_price" value="{{ old('online_price', $product->online_price) }}"></div>
        </div>
        <div class="card card-pad space-y-2">
            <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
            @unless($product->exists)<button class="btn btn-light w-full" name="next" value="new">{{ __('সেভ করে আরেকটি যোগ') }}</button>@endunless
        </div>
    </div>
</form>
@endsection
