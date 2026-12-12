@extends('layouts.app')
@section('title', __('পণ্য'))
@section('content')
<x-page-header :title="__('পণ্য তালিকা')" :subtitle="num($totals->c).' '.__('টি পণ্য').' · '.__('স্টক মূল্য').' '.taka($totals->v)">
    <a href="{{ route('categories.index') }}" class="btn btn-light">{{ __('ক্যাটাগরি ও একক') }}</a>
    <div class="relative" x-data="{o:false}" @click.outside="o=false">
        <button class="btn btn-light" @click="o=!o"><x-icon name="download" class="w-4 h-4"/> {{ __('ইমপোর্ট/এক্সপোর্ট') }}</button>
        <div x-show="o" x-cloak class="absolute right-0 mt-1 w-64 card p-2 z-20 space-y-1">
            <a class="nav-item" href="{{ route('products.export', request()->query()) }}">{{ __('এক্সেল ডাউনলোড') }}</a>
            <a class="nav-item" target="_blank" href="{{ route('products.pdf', request()->query()) }}">{{ __('PDF প্রিন্ট') }}</a>
            <a class="nav-item" target="_blank" href="{{ route('products.barcodes', request()->query()) }}">{{ __('বারকোড লেবেল প্রিন্ট') }}</a>
            @if(can_do('products.add'))
            <form method="post" action="{{ route('products.import') }}" enctype="multipart/form-data" class="p-2 border-t space-y-2" style="border-color:var(--line)">@csrf
                <div class="text-sm font-semibold">{{ __('এক্সেল থেকে ইমপোর্ট') }}</div>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="text-sm w-full" required>
                <button class="btn btn-sm btn-dark w-full">{{ __('ইমপোর্ট') }}</button>
                <a class="text-xs text-primary" href="{{ route('products.template') }}">{{ __('নমুনা ফাইল ডাউনলোড') }}</a>
            </form>
            @endif
        </div>
    </div>
    @if(can_do('products.add'))<a href="{{ route('products.create') }}" class="btn btn-dark"><x-icon name="plus" class="w-4 h-4"/> {{ __('নতুন পণ্য') }}</a>@endif
</x-page-header>

<form class="card card-pad mb-4 grid grid-cols-2 md:grid-cols-5 gap-2">
    <input class="input col-span-2" name="q" value="{{ request('q') }}" placeholder="{{ __('নাম, বারকোড বা SKU দিয়ে খুঁজুন') }}">
    <select class="input" name="category" onchange="this.form.submit()"><option value="">{{ __('সব ক্যাটাগরি') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select class="input" name="stock" onchange="this.form.submit()">
        <option value="">{{ __('সব পণ্য') }}</option><option value="low" @selected(request('stock') === 'low')>{{ __('কম স্টক') }} ({{ num($low) }})</option>
        <option value="out" @selected(request('stock') === 'out')>{{ __('স্টক শেষ') }}</option><option value="online" @selected(request('stock') === 'online')>{{ __('অনলাইনে আছে') }}</option></select>
    <select class="input" name="sort" onchange="this.form.submit()">
        @foreach(['' => 'নতুন আগে', 'oldest' => 'পুরনো আগে', 'name' => 'নাম (ক-হ)', 'stock' => 'স্টক কম→বেশি', 'stock_desc' => 'স্টক বেশি→কম', 'price' => 'দাম কম→বেশি', 'price_desc' => 'দাম বেশি→কম'] as $k => $l)
            <option value="{{ $k }}" @selected(request('sort') == $k)>{{ __($l) }}</option>@endforeach</select>
</form>

<div class="card overflow-x-auto">
@if($products->count())
<table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th>{{ __('ক্যাটাগরি') }}</th><th class="text-right">{{ __('ক্রয়') }}</th><th class="text-right">{{ __('বিক্রয়') }}</th><th class="text-right">{{ __('স্টক') }}</th><th></th></tr></thead><tbody>
@foreach($products as $p)
<tr>
    <td><div class="flex items-center gap-3"><img src="{{ $p->imageUrl() }}" class="w-11 h-11 rounded-lg object-cover border" style="border-color:var(--line)" alt="" loading="lazy">
        <div><div class="font-semibold">{{ $p->name }}</div><div class="text-xs muted">{{ $p->barcode ? num($p->barcode) : '' }} @if($p->has_variants)<span class="badge badge-blue">{{ __('ভ্যারিয়েন্ট') }}</span>@endif @if($p->is_online)<span class="badge badge-gray">{{ __('অনলাইন') }}</span>@endif</div></div></div></td>
    <td class="muted">{{ $p->category?->name ?? '—' }}</td>
    <td class="text-right">{{ taka($p->purchase_price) }}</td>
    <td class="text-right font-semibold">{{ taka($p->sale_price) }}</td>
    <td class="text-right">@if($p->track_stock)<span class="{{ $p->stock <= 0 ? 'badge badge-red' : ($p->isLow() ? 'badge badge-amber' : 'text-income font-semibold') }}">{{ qty($p->stock) }} {{ $p->unit }}</span>@else<span class="muted">—</span>@endif</td>
    <td class="text-right whitespace-nowrap">
        <a href="{{ route('stock.history', ['product' => $p->id]) }}" class="btn btn-sm btn-light" title="{{ __('স্টক হিস্টোরি') }}"><x-icon name="clock" class="w-4 h-4"/></a>
        @if(can_do('products.edit'))<a href="{{ route('products.edit', $p) }}" class="btn btn-sm btn-light"><x-icon name="edit" class="w-4 h-4"/></a>@endif
        @if(can_do('products.delete'))<form method="post" action="{{ route('products.destroy', $p) }}" class="inline" data-confirm="{{ __('পণ্যটি মুছবেন?') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
    </td>
</tr>
@endforeach
</tbody></table>
@else <x-empty :text="__('কোনো পণ্য নেই। নতুন পণ্য যোগ করুন।')"/> @endif
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
