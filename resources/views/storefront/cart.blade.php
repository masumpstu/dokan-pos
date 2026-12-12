@extends('storefront.layout')
@section('title', __('কার্ট ও চেকআউট'))
@section('content')
<div x-data="{lines: [], loading: true, area: 'inside', promo: '', disc: 0, promoMsg: '', pay: '{{ $s['store_cod'] === '1' ? 'cod' : 'online' }}', saving: false, err: '',
    f: {name:'', phone:'', address:'', note:''}, ins: {{ (float) $s['store_delivery_charge_inside'] }}, outs: {{ (float) $s['store_delivery_charge_outside'] }},
    async load(){ const r = await fetch('{{ store_url('cart/data') }}', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, body: JSON.stringify({items: cart})}); this.lines = await r.json(); this.loading=false },
    sync(){ cart = this.lines.map(l => ({product_id:l.product_id, variant_id:l.variant_id, qty:l.qty})); save() },
    get sub(){ return this.lines.reduce((s,l)=>s+l.price*l.qty,0) }, get ship(){ return this.area==='inside'?this.ins:this.outs }, get total(){ return Math.max(0, this.sub - this.disc + this.ship) },
    async applyPromo(){ const r = await fetch('{{ store_url('promo') }}', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, body: JSON.stringify({code:this.promo, subtotal:this.sub})}); const j = await r.json(); this.disc = j.ok ? j.discount : 0; this.promoMsg = j.ok ? '✓' : j.message },
    async order(){ this.saving=true; this.err='';
        const r = await fetch('{{ store_url('checkout') }}', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
            body: JSON.stringify({...this.f, area:this.area, promo_code:this.disc ? this.promo : null, payment_method:this.pay, items: cart})});
        const j = await r.json(); this.saving=false;
        if (j.ok) { cart=[]; save(); location.href = j.redirect } else this.err = Object.values(j.errors||{}).flat()[0] || j.message }}" x-init="load()">
<h1 class="text-2xl font-bold mb-4">{{ __('কার্ট ও চেকআউট') }}</h1>
<template x-if="loading"><div class="space-y-3"><div class="skeleton h-20"></div><div class="skeleton h-20"></div><div class="skeleton h-20"></div></div></template>
<template x-if="!loading && !lines.length"><div class="card"><x-empty icon="cart" :text="__('কার্ট খালি')"/><div class="text-center pb-6"><a class="btn btn-dark" href="{{ store_url() }}">{{ __('কেনাকাটা করুন') }}</a></div></div></template>
<div x-show="!loading && lines.length" x-cloak class="grid lg:grid-cols-5 gap-4">
    <div class="lg:col-span-3 space-y-2">
        <template x-for="(l, i) in lines" :key="i"><div class="card p-3 flex gap-3 items-center">
            <img :src="l.image" class="w-16 h-16 rounded-lg object-cover" alt=""><div class="flex-1"><div class="font-semibold" x-text="l.name"></div><div class="text-sm muted" x-text="taka(l.price,0)"></div></div>
            <div class="flex items-center gap-1"><button class="w-8 h-8 border rounded-lg" style="border-color:var(--line)" @click="l.qty=Math.max(1,l.qty-1); sync()">−</button><span class="w-8 text-center" x-text="bn(l.qty)"></span><button class="w-8 h-8 border rounded-lg" style="border-color:var(--line)" @click="l.qty=Math.min(l.stock,l.qty+1); sync()">+</button></div>
            <div class="w-20 text-right font-bold" x-text="taka(l.price*l.qty,0)"></div><button class="text-rose-600" @click="lines.splice(i,1); sync()">✕</button></div></template>
    </div>
    <div class="lg:col-span-2 card card-pad space-y-3 h-fit">
        <input class="input" x-model="f.name" placeholder="{{ __('আপনার নাম') }} *"><input class="input" x-model="f.phone" inputmode="tel" placeholder="{{ __('মোবাইল নম্বর') }} *">
        <textarea class="input" rows="2" x-model="f.address" placeholder="{{ __('সম্পূর্ণ ঠিকানা') }} *"></textarea>
        <div class="grid grid-cols-2 gap-2"><label class="p-2 border rounded-xl text-center cursor-pointer text-sm" style="border-color:var(--line)" :class="area==='inside'&&'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" value="inside" x-model="area">{{ __('শহরের ভেতরে') }}<br><b x-text="taka(ins,0)"></b></label>
            <label class="p-2 border rounded-xl text-center cursor-pointer text-sm" style="border-color:var(--line)" :class="area==='outside'&&'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" value="outside" x-model="area">{{ __('শহরের বাইরে') }}<br><b x-text="taka(outs,0)"></b></label></div>
        <div class="flex gap-2"><input class="input" x-model="promo" placeholder="{{ __('প্রোমো কোড') }}"><button class="btn btn-light" @click="applyPromo()">{{ __('প্রয়োগ') }}</button></div><div class="text-sm" x-text="promoMsg"></div>
        <textarea class="input" rows="1" x-model="f.note" placeholder="{{ __('নোট (ঐচ্ছিক)') }}"></textarea>
        <div class="space-y-1 text-sm border-t pt-2" style="border-color:var(--line)"><div class="flex justify-between"><span>{{ __('সাবটোটাল') }}</span><span x-text="taka(sub)"></span></div>
            <div class="flex justify-between" x-show="disc"><span>{{ __('ছাড়') }}</span><span x-text="'-'+taka(disc)"></span></div><div class="flex justify-between"><span>{{ __('ডেলিভারি') }}</span><span x-text="taka(ship)"></span></div>
            <div class="flex justify-between text-lg font-bold"><span>{{ __('মোট') }}</span><span x-text="taka(total)"></span></div></div>
        <div class="grid grid-cols-2 gap-2">@if($s['store_cod'] === '1')<label class="p-2 border rounded-xl text-center cursor-pointer text-sm" style="border-color:var(--line)" :class="pay==='cod'&&'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" value="cod" x-model="pay">{{ __('ক্যাশ অন ডেলিভারি') }}</label>@endif
            @if($s['store_online_payment'] === '1' && \App\Support\Settings::platform('payment_gateway') !== 'manual')<label class="p-2 border rounded-xl text-center cursor-pointer text-sm" style="border-color:var(--line)" :class="pay==='online'&&'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" value="online" x-model="pay">{{ __('বিকাশ/নগদ/কার্ড') }}</label>@endif</div>
        <div class="text-due text-sm" x-text="err"></div>
        <button class="btn btn-dark w-full py-3 text-lg" :disabled="saving || !f.name || !f.phone || !f.address" @click="order()"><span x-show="!saving">{{ __('অর্ডার নিশ্চিত করুন') }}</span><span x-show="saving">...</span></button>
    </div>
</div>
</div>
@endsection
