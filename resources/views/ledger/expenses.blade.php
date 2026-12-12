@extends('layouts.app')
@php($isIncome = $kind === 'income') @php($r = $isIncome ? 'incomes' : 'expenses')
@section('title', $isIncome ? __('অন্যান্য আয়') : __('খরচের খাতা'))
@section('content')
<x-page-header :title="$isIncome ? __('অন্যান্য আয়') : __('খরচের খাতা')" :subtitle="bdate($from, false).' — '.bdate($to, false)">
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-light"><x-icon name="download" class="w-4 h-4"/> Excel</a>
</x-page-header>
<x-period-filter>
    <select class="input w-auto" name="category" onchange="this.form.submit()"><option value="">{{ __('সব খাত') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ __($c->name) }}</option>@endforeach</select>
</x-period-filter>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 space-y-4">
        <div class="card card-pad flex flex-wrap gap-4 items-center"><div><div class="muted text-sm">{{ __('মোট') }}</div><div class="text-2xl font-bold {{ $isIncome ? 'text-income' : 'text-due' }}">{{ taka($total) }}</div></div>
            <div class="flex flex-wrap gap-2">@foreach($byCat as $b)<span class="badge badge-gray">{{ __($b->category?->name ?? 'অন্যান্য') }}: {{ taka($b->s) }}</span>@endforeach</div></div>
        <div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('খাত') }}</th><th>{{ __('নোট') }}</th><th class="text-right">{{ __('টাকা') }}</th><th></th></tr></thead><tbody>
        @forelse($items as $e)<tr><td class="whitespace-nowrap">{{ bdate($e->expense_date, false) }}</td><td>{{ __($e->category?->name ?? '—') }}</td><td class="text-sm">{{ $e->note }}<div class="text-xs muted">{{ pay_label($e->payment_method) }}</div></td>
            <td class="text-right font-semibold {{ $isIncome ? 'text-income' : 'text-due' }}">{{ taka($e->amount) }}</td>
            <td class="text-right whitespace-nowrap">@if(can_do($r.'.edit'))<a href="{{ request()->fullUrlWithQuery(['edit' => $e->id]) }}" class="btn btn-sm btn-light"><x-icon name="edit" class="w-4 h-4"/></a>@endif
                @if(can_do($r.'.delete'))<form class="inline" method="post" action="{{ route($r.'.destroy', $e) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="btn btn-sm btn-light text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif</td></tr>
        @empty<tr><td colspan="5"><x-empty icon="wallet"/></td></tr>@endforelse</tbody></table></div>
        {{ $items->links() }}
    </div>
    @if(can_do($r.'.add'))
    <form method="post" action="{{ $editing ? route($r.'.update', $editing) : route($r.'.store') }}" class="card card-pad space-y-3 h-fit" x-data="{nc:false}">@csrf @if($editing) @method('put') @endif
        <h3 class="font-bold text-lg">{{ $editing ? __('এডিট') : ($isIncome ? __('নতুন আয়') : __('নতুন খরচ')) }}</h3>
        <div><label class="label">{{ __('টাকা') }}</label><input class="input text-xl" name="amount" inputmode="decimal" value="{{ old('amount', $editing?->amount) }}" required></div>
        <div><label class="label">{{ __('খাত') }}</label>
            <select x-show="!nc" class="input" name="expense_category_id">@foreach($categories as $c)<option value="{{ $c->id }}" @selected($editing?->expense_category_id == $c->id)>{{ __($c->name) }}</option>@endforeach</select>
            <input x-show="nc" x-cloak class="input" name="new_category" placeholder="{{ __('নতুন খাতের নাম') }}" :disabled="!nc">
            <button type="button" class="text-sm text-primary mt-1" @click="nc=!nc" x-text="nc ? '{{ __('তালিকা থেকে') }}' : '+ {{ __('নতুন খাত') }}'"></button></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('তারিখ') }}</label><input class="input" type="date" name="expense_date" value="{{ old('expense_date', $editing?->expense_date?->toDateString() ?? now()->toDateString()) }}" required></div>
        <div><label class="label">{{ __('মাধ্যম') }}</label><select class="input" name="payment_method">@foreach(['cash', 'bkash', 'nagad', 'bank', 'card'] as $m)<option value="{{ $m }}" @selected($editing?->payment_method === $m)>{{ pay_label($m) }}</option>@endforeach</select></div></div>
        <div><label class="label">{{ __('নোট') }}</label><input class="input" name="note" value="{{ old('note', $editing?->note) }}"></div>
        <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
        @if($editing)<a href="{{ route($r.'.index') }}" class="btn btn-light w-full">{{ __('বাতিল') }}</a>@endif
    </form>
    @endif
</div>
@endsection
