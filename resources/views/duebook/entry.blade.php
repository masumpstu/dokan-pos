@extends('layouts.app')
@section('title', __('বাকির এন্ট্রি'))
@section('content')
<x-page-header :title="$contact->name" :subtitle="$contact->balanceLabel().': '.taka(abs($contact->balance))" :back="route('contacts.show', $contact)"/>
<form method="post" action="{{ route('duebook.entry') }}" class="card card-pad max-w-lg space-y-3" x-data="{a:'{{ $action }}'}">@csrf
    <input type="hidden" name="contact_id" value="{{ $contact->id }}">
    <div class="grid grid-cols-2 gap-2">
        <label class="p-3 rounded-xl border text-center font-bold cursor-pointer" style="border-color:var(--line)" :class="a==='received' && 'bg-emerald-600 text-white'"><input type="radio" class="hidden" name="action" value="received" x-model="a">{{ __('পেয়েছি') }}<div class="text-xs font-normal">{{ __('টাকা জমা নিলাম') }}</div></label>
        <label class="p-3 rounded-xl border text-center font-bold cursor-pointer" style="border-color:var(--line)" :class="a==='gave' && 'bg-rose-600 text-white'"><input type="radio" class="hidden" name="action" value="gave" x-model="a">{{ __('দিয়েছি') }}<div class="text-xs font-normal">{{ __('টাকা দিলাম') }}</div></label>
        <label class="p-2 rounded-xl border text-center text-sm cursor-pointer" style="border-color:var(--line)" :class="a==='new_receivable' && 'bg-gray-900 text-white'"><input type="radio" class="hidden" name="action" value="new_receivable" x-model="a">{{ __('নতুন বাকি (পাবো)') }}</label>
        <label class="p-2 rounded-xl border text-center text-sm cursor-pointer" style="border-color:var(--line)" :class="a==='new_payable' && 'bg-gray-900 text-white'"><input type="radio" class="hidden" name="action" value="new_payable" x-model="a">{{ __('নতুন বাকি (দেবো)') }}</label>
    </div>
    <div><label class="label">{{ __('টাকা') }}</label><input class="input text-2xl font-bold" name="amount" inputmode="decimal" required autofocus value="{{ $action === 'received' && $contact->balance > 0 ? (float) $contact->balance : ($action === 'gave' && $contact->balance < 0 ? (float) abs($contact->balance) : '') }}"></div>
    <div class="grid grid-cols-2 gap-2" x-show="a==='received' || a==='gave'">
        <div><label class="label">{{ __('মাধ্যম') }}</label><select class="input" name="payment_method">@foreach(['cash', 'bkash', 'nagad', 'bank'] as $m)<option value="{{ $m }}">{{ pay_label($m) }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('তারিখ') }}</label><input class="input" type="datetime-local" name="entry_date"></div></div>
    <div><label class="label">{{ __('নোট') }}</label><input class="input" name="note"></div>
    @if($contact->phone)<label class="flex gap-2 items-center text-sm"><input type="checkbox" name="sms" value="1"> {{ __('কন্টাক্টকে এসএমএস পাঠান') }}</label>@endif
    <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
</form>
@endsection
