@extends('layouts.app')
@section('title', __('দ্রুত বিক্রি'))
@section('content')
<x-page-header :title="__('দ্রুত বিক্রি')" :subtitle="__('পণ্য ছাড়া শুধু টাকার অংক দিয়ে বিক্রি')"/>
<div class="grid lg:grid-cols-2 gap-4">
<form method="post" action="{{ route('invoices.store') }}" class="card card-pad space-y-3" x-data="{pt:'cash', amount:'', paid:'', q:'', res:[], contact:null,
      async find(){ if(!this.q){this.res=[];return} this.res = await (await fetch('{{ route('contacts.search') }}?q='+encodeURIComponent(this.q))).json() }}">@csrf
    <input type="hidden" name="type" value="quick_sale">
    <div><label class="label">{{ __('টাকার পরিমাণ') }}</label><input class="input text-3xl font-bold py-3" name="amount" x-model="amount" inputmode="decimal" required autofocus placeholder="০"></div>
    <div><label class="label">{{ __('কেনা দাম / খরচ (লাভ হিসাবের জন্য, ঐচ্ছিক)') }}</label><input class="input" name="cost" inputmode="decimal"></div>
    <div class="grid grid-cols-3 gap-2">@foreach(['cash' => 'নগদ', 'due' => 'বাকি', 'partial' => 'আংশিক', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ (MFS)', 'card' => 'কার্ড'] as $k => $l)
        <label class="py-2 rounded-xl border font-semibold text-center cursor-pointer" style="border-color:var(--line)" :class="pt==='{{ $k }}' && 'bg-gray-900 text-white'"><input type="radio" class="hidden" name="payment_type" value="{{ $k }}" x-model="pt">{{ __($l) }}</label>@endforeach</div>
    <div x-show="pt==='partial'"><label class="label">{{ __('কত টাকা পরিশোধ') }}</label><input class="input" name="paid" x-model="paid" inputmode="decimal"></div>
    <div x-show="['bkash','nagad','card'].includes(pt)"><label class="label">{{ __('ট্রানজেকশন আইডি') }}</label><input class="input" name="payment_ref"></div>
    <div class="relative"><label class="label">{{ __('কাস্টমার (বাকির জন্য আবশ্যক)') }}</label>
        <input type="hidden" name="contact_id" :value="contact?.id">
        <template x-if="contact"><div class="flex justify-between p-2 border rounded-xl" style="border-color:var(--line)"><span x-text="contact.name"></span><button type="button" @click="contact=null">✕</button></div></template>
        <input x-show="!contact" class="input" x-model="q" @input.debounce.250ms="find()" placeholder="{{ __('নাম বা মোবাইল') }}">
        <div x-show="res.length && !contact" class="absolute z-10 left-0 right-0 card mt-1"><template x-for="c in res"><button type="button" class="block w-full text-left px-3 py-2 hover:bg-black/5" @click="contact=c;res=[]" x-text="c.name+' '+bn(c.phone||'')"></button></template></div>
    </div>
    <div><label class="label">{{ __('নোট (কী বিক্রি হলো)') }}</label><input class="input" name="note"></div>
    <button class="btn btn-dark w-full py-3 text-lg">{{ __('বিক্রি করুন') }}</button>
</form>
<div class="card"><div class="p-4 font-bold">{{ __('সাম্প্রতিক দ্রুত বিক্রি') }}</div>
<table class="tbl"><tbody>@forelse($recent as $r)<tr><td><a class="font-semibold hover:underline" href="{{ route('invoices.show', $r) }}">{{ $r->number }}</a><div class="text-xs muted">{{ bdate($r->invoice_date) }} · {{ $r->note }}</div></td><td>{{ $r->partyName() }}</td><td class="text-right font-bold">{{ taka($r->total) }}@if($r->due > 0)<div class="text-xs text-due">{{ __('বাকি') }} {{ taka($r->due) }}</div>@endif</td></tr>
@empty<tr><td><x-empty/></td></tr>@endforelse</tbody></table></div>
</div>
@endsection
