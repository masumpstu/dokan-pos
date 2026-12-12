@extends('layouts.app')
@section('title', __('কন্টাক্ট'))
@section('content')
<x-page-header :title="__('কন্টাক্ট')">
    <a href="{{ route('contacts.index', request()->query() + ['export' => 1]) }}" class="btn btn-light"><x-icon name="download" class="w-4 h-4"/> Excel</a>
    @if(can_do('contacts.add'))<a href="{{ route('contacts.create', ['type' => $type]) }}" class="btn btn-dark">+ {{ __('নতুন') }} {{ __(\App\Models\Contact::TYPES[$type]) }}</a>@endif
</x-page-header>
<div class="pill-tabs mb-3">@foreach(\App\Models\Contact::TYPES as $k => $l)<a href="{{ route('contacts.index', ['type' => $k]) }}" class="{{ $type === $k ? 'active' : '' }}">{{ __($l) }} ({{ num($counts[$k] ?? 0) }})</a>@endforeach</div>
<form class="flex flex-wrap gap-2 mb-3"><input type="hidden" name="type" value="{{ $type }}">
    <input class="input w-64" name="q" value="{{ request('q') }}" placeholder="{{ __('নাম বা মোবাইল') }}">
    <select class="input w-auto" name="due" onchange="this.form.submit()"><option value="">{{ __('সব') }}</option><option value="receivable" @selected(request('due') === 'receivable')>{{ __('পাবো') }}</option><option value="payable" @selected(request('due') === 'payable')>{{ __('দেবো') }}</option></select>
    <select class="input w-auto" name="sort" onchange="this.form.submit()"><option value="">{{ __('নাম অনুযায়ী') }}</option><option value="balance" @selected(request('sort') === 'balance')>{{ __('বাকি অনুযায়ী') }}</option></select>
</form>
<div class="grid md:grid-cols-2 gap-3">
@forelse($contacts as $c)
    <a href="{{ route('contacts.show', $c) }}" class="stat flex items-center gap-3">
        @if($c->photo)<img src="{{ $c->photoUrl() }}" class="w-12 h-12 rounded-full object-cover" alt="">@else<span class="w-12 h-12 rounded-full grid place-items-center text-white font-bold bg-indigo-500">{{ mb_substr($c->name, 0, 1) }}</span>@endif
        <div class="flex-1 min-w-0"><div class="font-semibold truncate">{{ $c->name }}</div><div class="text-sm muted">{{ num($c->phone) }}{{ $c->designation ? ' · '.$c->designation : '' }}</div></div>
        @if($c->balance != 0)<div class="text-right"><div class="font-bold {{ $c->balance > 0 ? 'text-income' : 'text-due' }}">{{ taka(abs($c->balance)) }}</div><div class="text-xs muted">{{ $c->balanceLabel() }}</div></div>@endif
    </a>
@empty <div class="md:col-span-2 card"><x-empty icon="users"/></div> @endforelse
</div>
<div class="mt-4">{{ $contacts->links() }}</div>
@endsection
