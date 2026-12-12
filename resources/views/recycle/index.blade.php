@extends('layouts.app')
@section('title', __('রিসাইকেল বিন'))
@section('content')
<x-page-header :title="__('রিসাইকেল বিন')" :subtitle="__('মুছে ফেলা জিনিস এখান থেকে ফিরিয়ে আনা যায়')"/>
<div class="pill-tabs mb-3">@foreach(['products' => 'পণ্য', 'invoices' => 'ইনভয়েস', 'contacts' => 'কন্টাক্ট', 'expenses' => 'খরচ/আয়'] as $k => $l)<a href="{{ route('recycle.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'active' : '' }}">{{ __($l) }} ({{ num($counts[$k]) }})</a>@endforeach</div>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('নাম') }}</th><th>{{ __('মুছেছেন') }}</th><th></th></tr></thead><tbody>
@forelse($items as $m)
<tr><td class="font-semibold">@switch($tab)
    @case('products'){{ $m->name }} <span class="muted text-sm">{{ taka($m->sale_price) }}</span>@break
    @case('invoices'){{ $m->number }} — {{ __($m->typeLabel()) }} <span class="muted text-sm">{{ taka($m->total) }}</span>@break
    @case('contacts'){{ $m->name }} <span class="muted text-sm">{{ num($m->phone) }}</span>@break
    @default{{ $m->note ?: __('খরচ') }} <span class="muted text-sm">{{ taka($m->amount) }}</span>
@endswitch</td><td class="text-sm muted">{{ bdate($m->deleted_at) }}</td>
<td class="text-right whitespace-nowrap">@if(can_do('recycle_bin.edit'))<form class="inline" method="post" action="{{ route('recycle.restore', [$tab, $m->id]) }}">@csrf<button class="btn btn-sm btn-green">{{ __('ফিরিয়ে আনুন') }}</button></form>@endif
@if(can_do('recycle_bin.delete'))<form class="inline" method="post" action="{{ route('recycle.destroy', [$tab, $m->id]) }}" data-confirm="{{ __('স্থায়ীভাবে মুছবেন? আর ফেরত আনা যাবে না।') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600">{{ __('স্থায়ী মুছুন') }}</button></form>@endif</td></tr>
@empty<tr><td colspan="3"><x-empty icon="trash" :text="__('রিসাইকেল বিন খালি')"/></td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
