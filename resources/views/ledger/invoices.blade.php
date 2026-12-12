@extends('layouts.app')
@section('title', $kind === 'sales' ? __('বিক্রির খাতা') : __('কেনার খাতা'))
@section('content')
<x-page-header :title="$kind === 'sales' ? __('বিক্রির খাতা') : __('কেনার খাতা')" :subtitle="bdate($from, false).' — '.bdate($to, false)">
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-light"><x-icon name="download" class="w-4 h-4"/> Excel</a>
    <a href="{{ $kind === 'sales' ? route('pos.index') : route('purchase.create') }}" class="btn btn-dark">+ {{ $kind === 'sales' ? __('নতুন বিক্রি') : __('নতুন কেনা') }}</a>
</x-page-header>
<x-period-filter>
    <input class="input w-48" name="q" value="{{ request('q') }}" placeholder="{{ __('ইনভয়েস নং / নাম / মোবাইল') }}">
    <select class="input w-auto" name="type" onchange="this.form.submit()"><option value="">{{ __('সব ধরন') }}</option>@foreach($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ __(\App\Models\Invoice::TYPES[$t]) }}</option>@endforeach</select>
    <select class="input w-auto" name="payment" onchange="this.form.submit()"><option value="">{{ __('সব পেমেন্ট') }}</option>
        @foreach(['paid' => 'পরিশোধিত', 'due' => 'বাকি আছে', 'cash' => 'নগদ', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ (MFS)', 'card' => 'কার্ড'] as $k => $l)<option value="{{ $k }}" @selected(request('payment') === $k)>{{ __($l) }}</option>@endforeach</select>
</x-period-filter>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad"><div class="muted text-sm">{{ __('মোট') }} ({{ num($sum->c) }})</div><div class="text-xl font-bold {{ $kind === 'sales' ? 'text-income' : 'text-purchase' }}">{{ taka($sum->t) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('পরিশোধ') }}</div><div class="text-xl font-bold">{{ taka($sum->p) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('বাকি') }}</div><div class="text-xl font-bold text-due">{{ taka($sum->d) }}</div></div>
    @if($kind === 'sales' && can_do('reports.view'))<div class="card card-pad"><div class="muted text-sm">{{ __('মোট লাভ') }}</div><div class="text-xl font-bold text-income">{{ taka($sum->profit) }}</div></div>@endif
</div>
<div class="card overflow-x-auto">
<table class="tbl"><thead><tr><th>{{ __('ইনভয়েস') }}</th><th>{{ $kind === 'sales' ? __('কাস্টমার') : __('সাপ্লায়ার') }}</th><th class="text-right">{{ __('মোট') }}</th><th class="text-right">{{ __('পরিশোধ') }}</th><th class="text-right">{{ __('বাকি') }}</th><th></th></tr></thead><tbody>
@forelse($invoices as $i)
<tr><td><a href="{{ route('invoices.show', $i) }}" class="font-semibold hover:underline">{{ $i->number }}</a> @if(str_ends_with($i->type, 'return'))<span class="badge badge-amber">{{ __('ফেরত') }}</span>@elseif($i->type === 'quick_sale')<span class="badge badge-gray">{{ __('দ্রুত') }}</span>@endif
    @if($i->source === 'online')<span class="badge badge-blue">{{ __('অনলাইন') }}</span>@endif<div class="text-xs muted">{{ bdate($i->invoice_date) }}</div></td>
    <td>{{ $i->partyName() }}<div class="text-xs muted">{{ num($i->partyPhone()) }}</div></td>
    <td class="text-right font-semibold">{{ taka($i->total) }}</td><td class="text-right">{{ taka($i->paid) }}<div class="text-xs muted">{{ pay_label($i->payment_method) }}</div></td>
    <td class="text-right">@if($i->due > 0)<span class="badge badge-red">{{ taka($i->due) }}</span>@else<span class="badge badge-green">{{ __('পরিশোধিত') }}</span>@endif</td>
    <td class="text-right whitespace-nowrap"><a class="btn btn-sm btn-light" href="{{ route('invoices.show', $i) }}"><x-icon name="eye" class="w-4 h-4"/></a>
        <a class="btn btn-sm btn-light" target="_blank" href="{{ route('invoices.print', [$i, 'auto' => 1]) }}"><x-icon name="printer" class="w-4 h-4"/></a>
        @if(in_array($i->type, ['sale', 'purchase']) && can_do($kind.'.edit'))<a class="btn btn-sm btn-light" href="{{ route('invoices.edit', $i) }}"><x-icon name="edit" class="w-4 h-4"/></a>@endif</td></tr>
@empty <tr><td colspan="6"><x-empty icon="receipt"/></td></tr> @endforelse
</tbody></table></div>
<div class="mt-4">{{ $invoices->links() }}</div>
@endsection
