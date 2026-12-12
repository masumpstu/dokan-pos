@extends('layouts.app')
@section('title', __('প্রোমো কোড'))
@section('content')
<x-page-header :title="__('প্রোমো কোড')"/>
@include('store._nav')
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('কোড') }}</th><th>{{ __('ছাড়') }}</th><th>{{ __('শর্ত') }}</th><th>{{ __('ব্যবহার') }}</th><th></th></tr></thead><tbody>
@forelse($promos as $p)<tr><td class="font-bold">{{ $p->code }}</td><td>{{ $p->type === 'percent' ? num((float) $p->value).'%' : taka($p->value) }}</td>
<td class="text-sm">{{ $p->min_order > 0 ? __('ন্যূনতম').' '.taka($p->min_order, 0) : '' }} {{ $p->expires_at ? '· '.__('মেয়াদ').' '.bdate($p->expires_at, false) : '' }}</td><td>{{ num($p->used) }}{{ $p->max_uses ? '/'.num($p->max_uses) : '' }}</td>
<td class="text-right whitespace-nowrap"><form class="inline" method="post" action="{{ route('store.promos.toggle', $p) }}">@csrf<button class="badge {{ $p->is_active ? 'badge-green' : 'badge-gray' }}">{{ $p->is_active ? __('চালু') : __('বন্ধ') }}</button></form>
<form class="inline" method="post" action="{{ route('store.promos.destroy', $p) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="text-rose-600 ml-2">✕</button></form></td></tr>
@empty<tr><td colspan="5"><x-empty icon="gift"/></td></tr>@endforelse</tbody></table></div>
<form method="post" action="{{ route('store.promos.store') }}" class="card card-pad space-y-2">@csrf<h3 class="font-bold">{{ __('নতুন প্রোমো কোড') }}</h3>
<input class="input uppercase" name="code" placeholder="EID10" required>
<div class="grid grid-cols-2 gap-2"><select class="input" name="type"><option value="percent">%</option><option value="amount">৳</option></select><input class="input" name="value" placeholder="{{ __('পরিমাণ') }}" required></div>
<input class="input" name="min_order" placeholder="{{ __('ন্যূনতম অর্ডার') }}"><input class="input" name="max_discount" placeholder="{{ __('সর্বোচ্চ ছাড় (৳)') }}">
<input class="input" name="max_uses" placeholder="{{ __('কতবার ব্যবহার করা যাবে') }}"><div><label class="label">{{ __('মেয়াদ শেষ') }}</label><input class="input" type="date" name="expires_at"></div>
<button class="btn btn-dark w-full">{{ __('সেভ') }}</button></form>
</div>
@endsection
