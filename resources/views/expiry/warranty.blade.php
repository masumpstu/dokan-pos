@extends('layouts.app')
@section('title', __('ওয়ারেন্টি'))
@section('content')
<x-page-header :title="__('ওয়ারেন্টি পণ্য')" :subtitle="num($active).' '.__('টি বিক্রিত পণ্যের ওয়ারেন্টি চালু আছে')" :back="route('expiry.index')"/>
<form class="card card-pad mb-4 flex flex-wrap gap-2"><input class="input flex-1 min-w-60" name="q" value="{{ request('q') }}" placeholder="{{ __('ইনভয়েস নং, সিরিয়াল বা কাস্টমারের মোবাইল দিয়ে খুঁজুন') }}"><button class="btn btn-dark">{{ __('খুঁজুন') }}</button></form>
@if(request('q'))
<div class="card mb-4 overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th>{{ __('ইনভয়েস') }}</th><th>{{ __('কাস্টমার') }}</th><th>{{ __('ওয়ারেন্টি শেষ') }}</th></tr></thead><tbody>
@forelse($results as $it)<tr><td class="font-semibold">{{ $it->name }}@if($it->serial)<div class="text-xs muted">SN: {{ $it->serial }}</div>@endif</td><td><a class="text-primary" href="{{ route('invoices.show', $it->invoice_id) }}">{{ $it->invoice?->number }}</a><div class="text-xs muted">{{ bdate($it->invoice?->invoice_date, false) }}</div></td>
<td>{{ $it->invoice?->partyName() }}</td><td><span class="badge {{ $it->warranty_until->isPast() ? 'badge-red' : 'badge-green' }}">{{ bdate($it->warranty_until, false) }} — {{ $it->warranty_until->isPast() ? __('শেষ') : __('চালু') }}</span></td></tr>
@empty<tr><td colspan="4"><x-empty/></td></tr>@endforelse</tbody></table></div>
@endif
<div class="card"><div class="p-4 font-bold">{{ __('ওয়ারেন্টিযুক্ত পণ্য') }}</div><table class="tbl"><tbody>@forelse($products as $p)<tr><td>{{ $p->name }}</td><td class="text-right">{{ num($p->warranty_days) }} {{ __('দিন') }}</td></tr>@empty<tr><td><x-empty/></td></tr>@endforelse</tbody></table></div>
@endsection
