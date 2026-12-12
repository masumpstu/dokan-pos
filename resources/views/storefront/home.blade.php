@extends('storefront.layout')
@section('content')
@php($s = \App\Support\Settings::all())
@if(!request('q') && !request('category') && !request('page'))
    @if($s['store_banner'])<img src="{{ upload_url($s['store_banner']) }}" class="w-full max-h-80 object-cover rounded-[var(--radius)] mb-6" alt="">
    @else<div class="rounded-[var(--radius)] p-8 md:p-12 mb-6 text-white" style="background:linear-gradient(120deg,var(--primary),color-mix(in srgb,var(--primary) 55%,#000))"><h1 class="text-3xl md:text-4xl font-bold">{{ $s['store_title'] ?: shop()->name }}</h1><p class="opacity-85 mt-2 text-lg">{{ $s['store_tagline'] }}</p></div>@endif
    @if($featured->count())<h2 class="text-xl font-bold mb-3">★ {{ __('ফিচার্ড পণ্য') }}</h2><div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-8">@foreach($featured as $p)@include('storefront._card')@endforeach</div>@endif
@endif
@if($categories->count())<div class="flex gap-2 overflow-x-auto pb-2 mb-4"><a href="{{ store_url() }}" class="badge px-3 py-1.5 whitespace-nowrap {{ !request('category') ? 'bg-gray-900 text-white' : 'badge-gray' }}">{{ __('সব') }}</a>
    @foreach($categories as $c)<a href="{{ store_url('?category='.$c->id) }}" class="badge px-3 py-1.5 whitespace-nowrap {{ request('category') == $c->id ? 'bg-gray-900 text-white' : 'badge-gray' }}">{{ $c->name }}</a>@endforeach</div>@endif
<div class="flex justify-between items-center mb-3"><h2 class="text-xl font-bold">{{ request('q') ? __('খোঁজার ফলাফল').': '.request('q') : __('সব পণ্য') }}</h2>
    <select class="input w-auto" onchange="location.href='{{ store_url() }}?{{ http_build_query(request()->except('sort', 'page')) }}&sort='+this.value"><option value="">{{ __('নতুন') }}</option><option value="price" @selected(request('sort') === 'price')>{{ __('দাম কম') }}</option><option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('দাম বেশি') }}</option></select></div>
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">@forelse($products as $p)@include('storefront._card')@empty<div class="col-span-full card"><x-empty/></div>@endforelse</div>
<div class="mt-6">{{ $products->links() }}</div>
@endsection
