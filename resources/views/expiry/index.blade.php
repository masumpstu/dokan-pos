@extends('layouts.app')
@section('title', __('মেয়াদোত্তীর্ণ পণ্য'))
@section('content')
<x-page-header :title="__('মেয়াদোত্তীর্ণ ও ওয়ারেন্টি')"><a href="{{ route('warranty.index') }}" class="btn btn-light">{{ __('ওয়ারেন্টি পণ্য') }} →</a></x-page-header>
<div class="grid lg:grid-cols-2 gap-4">
@foreach([[__('মেয়াদ শেষ হয়ে গেছে'), $expired, 'badge-red'], [__('মেয়াদ শেষ হবে').' ('.num($days).' '.__('দিনের মধ্যে').')', $soon, 'badge-amber']] as [$title, $list, $b])
<div class="card"><div class="p-4 flex justify-between"><h3 class="font-bold">{{ $title }}</h3><span class="badge {{ $b }}">{{ num($list->count()) }}</span></div>
<table class="tbl"><tbody>@forelse($list as $p)<tr><td><a href="{{ route('products.edit', $p) }}" class="font-semibold hover:underline">{{ $p->name }}</a><div class="text-xs muted">{{ __('স্টক') }} {{ qty($p->stock) }} {{ $p->unit }} · {{ taka($p->stockValue()) }}</div></td>
<td class="text-right"><span class="badge {{ $b }}">{{ bdate($p->expiry_date, false) }}</span><div class="text-xs muted">{{ $p->expiry_date->isPast() ? num((int) $p->expiry_date->diffInDays(now())).' '.__('দিন আগে') : num((int) now()->diffInDays($p->expiry_date) + 1).' '.__('দিন বাকি') }}</div></td></tr>
@empty<tr><td><x-empty icon="clock"/></td></tr>@endforelse</tbody></table></div>
@endforeach
</div>
<form class="mt-3 flex gap-2 items-center text-sm"><span>{{ __('সতর্কতার দিন') }}</span><input class="input w-24" type="number" name="days" value="{{ $days }}"><button class="btn btn-sm btn-light">{{ __('আপডেট') }}</button></form>
@endsection
