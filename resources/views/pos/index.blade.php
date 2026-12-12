@extends('layouts.app')
@section('title', $mode === 'purchase' ? __('কেনা') : __('বিক্রি করুন'))
@section('main-class', 'pb-28 lg:pb-6')
@section('content')
@php
$isBuy = $mode === 'purchase';
$cfg = [
  'mode' => $mode, 'products' => $products, 'categories' => $categories, 'edit' => $edit, 'shopId' => shop()->id,
  'allowNegative' => setting('allow_negative_stock') === '1', 'csrf' => csrf_token(), 'vat' => (float) setting('vat_percent', 0),
  'urls' => ['store' => route('invoices.store'), 'update' => $edit ? route('invoices.update', $edit['id']) : null, 'contacts' => route('contacts.search')],
  't' => ['notFound' => __('এই বারকোডের পণ্য নেই'), 'clear' => __('কার্ট খালি করবেন?'), 'stock' => __('কিছু পণ্যের স্টক কম। পরিমাণ ঠিক করুন।'),
          'needCustomer' => __('বাকিতে বিক্রি করতে কাস্টমার বাছাই করুন।'), 'needSupplier' => __('বাকিতে কিনতে সাপ্লায়ার বাছাই করুন।'),
          'failed' => __('সেভ হয়নি'), 'offlineEdit' => __('অফলাইনে এডিট করা যাবে না')],
];
@endphp
<div x-data="pos(@js($cfg))" class="relative">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h1 class="text-xl md:text-2xl font-bold">{{ $edit ? __('ইনভয়েস এডিট').' — '.$edit['number'] : ($isBuy ? __('পণ্য কিনুন') : __('বিক্রি করুন')) }}</h1>
        <div class="flex items-center gap-2">
            <span x-show="!online" x-cloak class="badge badge-amber">{{ __('অফলাইন — বিক্রি সেভ থাকবে') }}</span>
            <span x-show="queue.length" x-cloak class="badge badge-blue"><span x-text="bn(queue.length)"></span>&nbsp;{{ __('টি সিঙ্ক বাকি') }}</span>
            @unless($isBuy)
            <div class="pill-tabs"><button :class="tier==='retail'&&'active'" @click="setTier('retail')">{{ __('খুচরা') }}</button><button :class="tier==='wholesale'&&'active'" @click="setTier('wholesale')">{{ __('পাইকারি') }}</button></div>
            @endunless
        </div>
    </div>

    <div class="grid lg:grid-cols-5 gap-4">
        {{-- Products --}}
        <div class="lg:col-span-3 space-y-3">
            <div class="card p-3 space-y-3" x-data="scanner()">
                <div class="flex gap-2">
                    <div class="relative flex-1"><x-icon name="search" class="w-5 h-5 absolute left-3 top-2.5 muted"/>
                        <input x-ref="search" class="input pl-10" x-model="q" @keydown.enter.prevent="searchEnter()" placeholder="{{ __('পণ্যের নাম বা বারকোড (F2)') }}" autofocus></div>
                    <button class="btn btn-light" @click="start()" title="{{ __('ক্যামেরা দিয়ে স্ক্যান') }}"><x-icon name="camera"/></button>
                </div>
                <div class="flex gap-2 overflow-x-auto pb-1">
                    <button class="badge whitespace-nowrap px-3 py-1.5" :class="cat==='' ? 'bg-gray-900 text-white' : 'badge-gray'" @click="cat=''">{{ __('সব') }}</button>
                    <template x-for="c in categories" :key="c.id"><button class="badge whitespace-nowrap px-3 py-1.5" :class="cat==c.id ? 'bg-gray-900 text-white' : 'badge-gray'" @click="cat=c.id" x-text="c.name"></button></template>
                </div>
                <div x-show="error" x-cloak class="text-sm text-due" x-text="error"></div>
                {{-- camera modal --}}
                <div x-show="open" x-cloak class="fixed inset-0 z-50 bg-black/70 grid place-items-center p-4">
                    <div class="card p-3 w-full max-w-md"><div id="scanner-view" class="w-full rounded-lg overflow-hidden bg-black min-h-60"></div>
                        <div class="flex justify-between items-center mt-2"><span class="text-sm" x-text="msg"></span><button class="btn btn-dark" @click="stop()">{{ __('বন্ধ') }}</button></div></div>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                <template x-for="p in filtered" :key="p.id">
                    <div class="card p-2 flex flex-col">
                        <img :src="p.image" class="aspect-[4/3] w-full object-cover rounded-lg mb-2" loading="lazy" alt="">
                        <div class="text-sm font-semibold leading-snug line-clamp-2 min-h-[2.6em]" x-text="p.name"></div>
                        <div class="flex items-center justify-between mt-1 text-sm">
                            <span class="font-bold" x-text="taka(priceOf(p, null))"></span>
                            <span :class="p.track_stock && p.stock <= 0 ? 'text-due' : 'muted'" class="text-xs" x-text="p.track_stock ? bn(p.stock) + ' ' + p.unit : ''"></span>
                        </div>
                        <button class="btn btn-sm mt-2 w-full {{ $isBuy ? 'btn-primary' : 'btn-dark' }}" @click="pick(p)"><span x-text="p.variants.length ? '{{ __('বাছাই') }} ▾' : '+ {{ __('যোগ') }}'"></span></button>
                    </div>
                </template>
                <div x-show="!filtered.length" class="col-span-full card"><x-empty/>@if(can_do('products.add'))<div class="text-center pb-6"><a class="btn btn-light" href="{{ route('products.create') }}">+ {{ __('নতুন পণ্য') }}</a></div>@endif</div>
            </div>
        </div>

        {{-- Cart --}}
        <div class="lg:col-span-2">
            <div class="card lg:sticky lg:top-20 flex flex-col max-h-none lg:max-h-[calc(100vh-6.5rem)]" :class="cartOpen ? 'fixed inset-x-0 bottom-0 top-14 z-40 rounded-none lg:static' : 'hidden lg:flex'">
                <div class="p-3 flex items-center justify-between border-b" style="border-color:var(--line)">
                    <div class="font-bold">{{ __('কার্ট') }} (<span x-text="bn(cart.length)"></span>)</div>
                    <div class="flex gap-2"><button class="text-sm text-due" @click="clear()">{{ __('খালি করুন') }}</button><button class="lg:hidden btn btn-sm btn-light" @click="cartOpen=false">✕</button></div>
                </div>
                <div class="flex-1 overflow-y-auto p-3 space-y-2">
                    <template x-for="i in cart" :key="i.key">
                        <div class="rounded-xl border p-2 transition" :class="i._f && 'ring-2 ring-emerald-400'" style="border-color:var(--line)">
                            <div class="flex justify-between gap-2"><div class="font-semibold text-sm" x-text="i.name"></div><button class="text-rose-600" @click="remove(i)">✕</button></div>
                            <div class="flex items-center gap-2 mt-1">
                                <button class="w-8 h-8 rounded-lg border" style="border-color:var(--line)" @click="inc(i,-1)">−</button>
                                <input class="input py-1 w-16 text-center" x-model="i.qty" inputmode="decimal">
                                <button class="w-8 h-8 rounded-lg border" style="border-color:var(--line)" @click="inc(i,1)">+</button>
                                <span class="text-xs muted">×</span>
                                <input class="input py-1 w-24 text-right" x-model="i.unit_price" inputmode="decimal" title="{{ __('দাম') }}">
                                <span class="ml-auto font-bold" x-text="taka(lineTotal(i))"></span>
                            </div>
                            <div class="flex items-center gap-2 mt-1 text-xs">
                                <span class="muted">{{ __('ছাড়') }}</span><input class="input py-0.5 w-20 text-right" x-model="i.discount" inputmode="decimal">
                                @if($isBuy)<span class="muted">{{ __('নতুন বিক্রয় মূল্য') }}</span><input class="input py-0.5 w-20 text-right" x-model="i.new_sale_price" :placeholder="i.sale_price" inputmode="decimal">@endif
                                <span x-show="overStock(i)" class="text-due ml-auto">{{ __('স্টক') }}: <span x-text="bn(i.stock)"></span></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="!cart.length" class="text-center muted py-10">{{ __('পণ্য যোগ করুন বা বারকোড স্ক্যান করুন') }}</div>
                </div>
                <div class="p-3 border-t space-y-1 text-sm" style="border-color:var(--line)">
                    <div class="flex justify-between"><span>{{ __('সাবটোটাল') }}</span><span x-text="taka(subtotal)"></span></div>
                    <div class="flex justify-between items-center gap-2"><span>{{ __('ছাড়') }}</span>
                        <div class="flex gap-1 items-center"><select class="input py-0.5 w-auto text-xs" x-model="discount_type"><option value="amount">৳</option><option value="percent">%</option></select>
                        <input class="input py-0.5 w-20 text-right" x-model="discount_value" inputmode="decimal"><span class="w-24 text-right" x-text="'-' + taka(discount)"></span></div></div>
                    <div class="flex justify-between items-center gap-2"><span>{{ __('ভ্যাট') }} %</span>
                        <div class="flex gap-1 items-center"><input class="input py-0.5 w-16 text-right" x-model="vat_percent" inputmode="decimal"><span class="w-24 text-right" x-text="taka(vat)"></span></div></div>
                    <div class="flex justify-between items-center gap-2"><span>{{ __('ডেলিভারি/অন্যান্য') }}</span><input class="input py-0.5 w-24 text-right" x-model="shipping" inputmode="decimal"></div>
                    <div class="flex justify-between text-lg font-bold pt-1"><span>{{ __('মোট') }}</span><span x-text="taka(total)"></span></div>
                    <button class="btn w-full mt-2 hidden lg:flex {{ $isBuy ? 'btn-primary' : 'btn-dark' }}" :disabled="!cart.length" @click="openPay()">{{ $isBuy ? __('কিনুন') : __('বিক্রি করুন') }} (F9)</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Sticky bottom bar (mobile) --}}
    <div class="fixed bottom-0 inset-x-0 z-30 lg:hidden p-3 border-t no-print" style="background:var(--surface);border-color:var(--line)">
        <div class="flex items-center gap-3">
            <button class="flex-1 text-left" @click="cartOpen=true"><div class="text-xs muted"><span x-text="bn(cart.length)"></span> {{ __('টি পণ্য') }} — {{ __('কার্ট দেখুন') }}</div><div class="text-xl font-bold" x-text="taka(total)"></div></button>
            <button class="btn px-8 py-3 {{ $isBuy ? 'btn-primary' : 'btn-dark' }}" :disabled="!cart.length" @click="openPay()">{{ $isBuy ? __('কিনুন') : __('বিক্রি') }}</button>
        </div>
    </div>

    {{-- Variant picker --}}
    <div x-show="variantPick" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="variantPick=null">
        <div class="card card-pad w-full max-w-sm"><h3 class="font-bold mb-3" x-text="variantPick?.name"></h3>
            <div class="space-y-2"><template x-for="v in (variantPick?.variants || [])" :key="v.id">
                <button class="w-full flex justify-between items-center p-3 rounded-xl border hover:bg-black/5" style="border-color:var(--line)" @click="add(variantPick, v)">
                    <span class="font-semibold" x-text="v.name"></span><span class="text-sm"><span x-text="taka(priceOf(variantPick, v))"></span> · <span class="muted" x-text="bn(v.stock)"></span></span></button>
            </template></div></div>
    </div>

    {{-- Payment --}}
    <div x-show="payOpen" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-end md:place-items-center" @click.self="payOpen=false">
        <div class="card w-full md:max-w-lg max-h-[92vh] overflow-y-auto rounded-b-none md:rounded-b-[var(--radius)]">
            <div class="p-4 border-b flex justify-between items-center" style="border-color:var(--line)"><h3 class="font-bold text-lg">{{ __('পেমেন্ট') }}</h3><button @click="payOpen=false">✕</button></div>
            <div class="p-4 space-y-4">
                <div class="text-center"><div class="muted text-sm">{{ __('মোট বিল') }}</div><div class="text-3xl font-bold" x-text="taka(total)"></div></div>
                <div class="grid grid-cols-3 gap-2">
                    @foreach(['cash' => 'নগদ', 'due' => 'বাকি', 'partial' => 'আংশিক', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ (MFS)', 'card' => 'কার্ড'] as $k => $l)
                        <button class="py-2 rounded-xl border font-semibold" style="border-color:var(--line)" :class="payment_type==='{{ $k }}' && 'bg-gray-900 text-white dark:bg-white dark:text-gray-900'" @click="payment_type='{{ $k }}'">{{ __($l) }}</button>
                    @endforeach
                </div>
                <div x-show="payment_type==='cash' || payment_type==='partial'">
                    <label class="label" x-text="payment_type==='partial' ? '{{ __('কত টাকা পরিশোধ') }}' : '{{ __('কত টাকা দিয়েছেন (ঐচ্ছিক)') }}'"></label>
                    <input x-ref="paid" class="input text-xl" x-model="paid" inputmode="decimal" @keydown.enter="submit()">
                    <div class="flex flex-wrap gap-1 mt-2" x-show="payment_type==='cash'">
                        <template x-for="n in [total, 100, 200, 500, 1000, 2000]"><button type="button" class="badge badge-gray px-3 py-1" @click="paid = n" x-text="taka(n, 0)"></button></template></div>
                </div>
                <div x-show="['bkash','nagad','card'].includes(payment_type)"><label class="label">{{ __('ট্রানজেকশন আইডি / রেফারেন্স') }}</label><input class="input" x-model="payment_ref"></div>
                <div class="grid grid-cols-2 gap-2 text-center">
                    <div class="rounded-xl p-2 bg-emerald-50 dark:bg-emerald-900/20"><div class="text-xs muted">{{ __('পরিশোধ') }}</div><div class="font-bold text-income" x-text="taka(paidAmount)"></div></div>
                    <div class="rounded-xl p-2 bg-rose-50 dark:bg-rose-900/20"><div class="text-xs muted" x-text="change > 0 ? '{{ __('ফেরত দিন') }}' : '{{ __('বাকি') }}'"></div><div class="font-bold text-due" x-text="taka(change > 0 ? change : dueAmount)"></div></div>
                </div>
                {{-- Customer / supplier --}}
                <div>
                    <label class="label">{{ $isBuy ? __('সাপ্লায়ার') : __('কাস্টমার') }} <span class="font-normal" x-show="dueAmount > 0">({{ __('বাকির জন্য আবশ্যক') }})</span></label>
                    <template x-if="contact"><div class="flex items-center justify-between p-2 rounded-xl border" style="border-color:var(--line)">
                        <div><div class="font-semibold" x-text="contact.name"></div><div class="text-xs muted"><span x-text="bn(contact.phone || '')"></span> <span x-show="contact.balance" :class="contact.balance > 0 ? 'text-income' : 'text-due'" x-text="'· ' + taka(Math.abs(contact.balance))"></span></div></div>
                        <button class="text-rose-600" @click="contact=null">✕</button></div></template>
                    <div x-show="!contact" class="relative">
                        <div class="flex gap-2"><input class="input" x-model="contactQ" @input.debounce.250ms="findContact()" placeholder="{{ __('নাম বা মোবাইল দিয়ে খুঁজুন') }}" :disabled="addContact">
                            <button class="btn btn-light whitespace-nowrap" @click="addContact=!addContact">+ {{ __('নতুন') }}</button></div>
                        <div x-show="contactResults.length" class="absolute z-10 left-0 right-0 mt-1 card max-h-56 overflow-y-auto">
                            <template x-for="c in contactResults" :key="c.id"><button class="w-full text-left px-3 py-2 hover:bg-black/5 flex justify-between" @click="chooseContact(c)"><span x-text="c.name"></span><span class="muted text-sm" x-text="bn(c.phone || '')"></span></button></template></div>
                        <div x-show="addContact" class="grid grid-cols-2 gap-2 mt-2"><input class="input" x-model="newContact.name" placeholder="{{ __('নাম') }}"><input class="input" x-model="newContact.phone" placeholder="{{ __('মোবাইল') }}" inputmode="tel"></div>
                    </div>
                </div>
                <details><summary class="cursor-pointer text-sm muted">{{ __('আরও (তারিখ, নোট)') }}</summary>
                    <div class="grid gap-2 mt-2"><input type="datetime-local" class="input" x-model="invoice_date"><textarea class="input" rows="2" x-model="note" placeholder="{{ __('নোট') }}"></textarea></div></details>
                <div x-show="error" class="text-due text-sm" x-text="error"></div>
                <button class="btn w-full py-3 text-lg {{ $isBuy ? 'btn-primary' : 'btn-dark' }}" :disabled="saving" @click="submit()"><span x-show="!saving">{{ __('নিশ্চিত করুন') }}</span><span x-show="saving">{{ __('সেভ হচ্ছে...') }}</span></button>
            </div>
        </div>
    </div>

    {{-- Result --}}
    <div x-show="result" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4">
        <div class="card card-pad w-full max-w-sm text-center space-y-3">
            <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 grid place-items-center text-3xl">✓</div>
            <h3 class="text-xl font-bold" x-text="result?.offline ? '{{ __('অফলাইনে সেভ হয়েছে') }}' : '{{ __('সম্পন্ন হয়েছে') }}'"></h3>
            <div x-show="result?.number" class="muted" x-text="result?.number"></div>
            <div x-show="result?.change > 0" class="text-lg">{{ __('ফেরত দিন') }}: <b class="text-due" x-text="taka(result?.change)"></b></div>
            <div class="grid grid-cols-2 gap-2" x-show="!result?.offline">
                <a class="btn btn-dark" :href="result?.print + '?auto=1'" target="_blank"><x-icon name="printer" class="w-4 h-4"/> {{ __('প্রিন্ট') }}</a>
                <a class="btn btn-light" :href="result?.url">{{ __('ইনভয়েস') }}</a>
            </div>
            <button class="btn btn-light w-full" @click="result=null; $refs.search.focus()">{{ $isBuy ? __('আরেকটি কেনা') : __('নতুন বিক্রি') }}</button>
        </div>
    </div>
</div>
@endsection
