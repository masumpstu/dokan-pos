<!doctype html>
@php($s = \App\Support\Settings::all()) @php($shopM = shop()) @php($theme = $s['store_theme'])
<html lang="{{ app()->getLocale() }}" data-numerals="{{ numeral_mode() }}" data-currency="{{ $s['currency'] }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', $s['store_meta_title'] ?: ($s['store_title'] ?: $shopM->name))</title>
<meta name="description" content="@yield('description', $s['store_meta_description'] ?: $s['store_tagline'])">
<meta property="og:title" content="@yield('title', $s['store_title'] ?: $shopM->name)"><meta property="og:image" content="@yield('og_image', upload_url($s['store_banner'] ?? $shopM->logo) ?? '')">
<link rel="icon" href="{{ upload_url($s['favicon'] ?? $shopM->logo, asset('icons/icon-192.png')) }}">
@include('partials.theme')
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>try{if(localStorage.getItem('dark')==='1')document.documentElement.classList.add('dark')}catch(e){}</script>
<style>
@if($theme === 'modern') .sf-header{background:var(--primary);color:#fff}.sf-header a,.sf-header button{color:#fff}.sf-card{border-radius:calc(var(--radius) + 6px)} @endif
@if($theme === 'minimal') .sf-card{box-shadow:none;border-color:transparent;background:transparent}.sf-card img{border-radius:var(--radius)} @endif
</style>
</head>
<body class="min-h-screen antialiased flex flex-col" x-data="{cart: JSON.parse(localStorage.getItem('cart_{{ $shopM->id }}') || '[]'), get count(){ return this.cart.reduce((s,i)=>s+i.qty,0) },
    save(){ localStorage.setItem('cart_{{ $shopM->id }}', JSON.stringify(this.cart)) },
    add(pid, vid, qty=1){ const k = this.cart.find(i => i.product_id===pid && (i.variant_id||null)===(vid||null)); k ? k.qty += qty : this.cart.push({product_id:pid, variant_id:vid||null, qty}); this.save(); this.toast = true; setTimeout(()=>this.toast=false, 1600) }, toast:false}">
<header class="sf-header sticky top-0 z-30 border-b" style="background:var(--surface);border-color:var(--line)">
    @if($s['header_image'] && request()->routeIs('*.home'))<div class="h-2" style="background:url('{{ upload_url($s['header_image']) }}') center/cover"></div>@endif
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center gap-3">
        <a href="{{ store_url() }}" class="flex items-center gap-2 font-heading font-bold text-lg min-w-0">
            @if($shopM->logo)<img src="{{ upload_url($shopM->logo) }}" class="h-10 w-10 rounded-lg object-cover" alt="">@endif<span class="truncate">{{ $s['store_title'] ?: $shopM->name }}</span></a>
        <form action="{{ store_url() }}" class="flex-1 max-w-md mx-auto hidden md:block"><input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('পণ্য খুঁজুন...') }}"></form>
        <div class="ml-auto flex items-center gap-1">
            <button class="p-2" onclick="toggleNumerals('{{ numeral_mode() }}')" title="{{ __('সংখ্যা') }}">{{ numeral_mode() === 'bn' ? '১২৩' : '123' }}</button>
            <button class="p-2" @click="document.documentElement.classList.toggle('dark'); localStorage.setItem('dark', document.documentElement.classList.contains('dark') ? '1' : '0')"><x-icon name="moon"/></button>
            <a href="{{ store_url('track') }}" class="p-2 hidden sm:block" title="{{ __('অর্ডার ট্র্যাক') }}"><x-icon name="truck"/></a>
            <a href="{{ store_url('cart') }}" class="relative p-2"><x-icon name="cart" class="w-6 h-6"/><span x-show="count" x-text="bn(count)" class="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-rose-600 text-white text-xs grid place-items-center"></span></a>
        </div>
    </div>
    <form action="{{ store_url() }}" class="md:hidden px-4 pb-3"><input class="input" name="q" value="{{ request('q') }}" placeholder="{{ __('পণ্য খুঁজুন...') }}"></form>
</header>
<main class="flex-1 max-w-6xl w-full mx-auto px-4 py-6 page-enter">@yield('content')</main>
<div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 btn btn-dark shadow-lg">✓ {{ __('কার্টে যোগ হয়েছে') }} — <a href="{{ store_url('cart') }}" class="underline">{{ __('কার্ট দেখুন') }}</a></div>
<footer class="border-t mt-10" style="background:var(--surface);border-color:var(--line)">
    <div class="max-w-6xl mx-auto px-4 py-8 grid md:grid-cols-3 gap-6 text-sm">
        <div><div class="font-heading font-bold text-lg mb-1">{{ $shopM->name }}</div><p class="muted">{{ $s['store_tagline'] }}</p>
            @if($shopM->address)<p class="mt-2">📍 {{ $shopM->address }}</p>@endif @if($shopM->phone)<p>📞 <a href="tel:{{ $shopM->phone }}">{{ num($shopM->phone) }}</a></p>@endif</div>
        <div><div class="font-bold mb-2">{{ __('তথ্য') }}</div>
            @foreach(\App\Models\StorePage::where('is_active', true)->get() as $pg)<a class="block muted hover:underline" href="{{ store_url('page/'.$pg->slug) }}">{{ __($pg->title) }}</a>@endforeach
            <a class="block muted hover:underline" href="{{ store_url('track') }}">{{ __('অর্ডার ট্র্যাক করুন') }}</a>
            <div class="flex gap-3 mt-3">@if($s['store_facebook'])<a href="{{ $s['store_facebook'] }}" target="_blank" class="text-primary">Facebook</a>@endif @if($s['store_whatsapp'])<a href="https://wa.me/{{ preg_replace('/\D/', '', str_starts_with($s['store_whatsapp'], '01') ? '88'.$s['store_whatsapp'] : $s['store_whatsapp']) }}" target="_blank" class="text-emerald-600">WhatsApp</a>@endif</div></div>
        <div>@if($s['store_map_embed'])@php($map = str_contains($s['store_map_embed'], '<iframe') ? (preg_match('/src="([^"]+)"/', $s['store_map_embed'], $m) ? $m[1] : '') : $s['store_map_embed'])
            @if(str_starts_with($map, 'https://'))<iframe src="{{ $map }}" class="w-full h-40 rounded-xl border-0" loading="lazy"></iframe>@endif @endif</div>
    </div>
    <div class="text-center text-xs muted pb-6">© {{ num(now()->year) }} {{ $shopM->name }} · {{ __('পাওয়ার্ড বাই') }} {{ \App\Support\Settings::platform('site_name') }}</div>
</footer>
@stack('scripts')
</body></html>
