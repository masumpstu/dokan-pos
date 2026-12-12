@extends('layouts.app')
@section('title', __('টপ-আপ'))
@section('content')
<x-page-header :title="__('টপ-আপ')"><span class="badge badge-blue px-3 py-1.5 text-sm">{{ __('এসএমএস ব্যালান্স') }}: {{ num(shop()->sms_balance) }}</span></x-page-header>
<div class="grid lg:grid-cols-2 gap-4 mb-4" x-data="{tab:'sms', pm: '{{ $gateway !== 'manual' ? 'gateway' : 'bkash' }}'}">
    <div class="card card-pad space-y-3">
        <div class="pill-tabs"><button :class="tab==='sms'&&'active'" @click="tab='sms'">{{ __('এসএমএস কিনুন') }}</button><button :class="tab==='recharge'&&'active'" @click="tab='recharge'">{{ __('মোবাইল রিচার্জ') }}</button></div>
        <form method="post" action="{{ route('topup.store') }}" class="space-y-3">@csrf
            <input type="hidden" name="type" :value="tab">
            <div x-show="tab==='sms'" class="grid grid-cols-3 gap-2">
                @foreach($packages as $n => $price)<label class="p-3 rounded-xl border text-center cursor-pointer has-[:checked]:ring-2 has-[:checked]:ring-[var(--primary)]" style="border-color:var(--line)"><input type="radio" name="sms_count" value="{{ $n }}" class="hidden" @checked($loop->first)><div class="font-bold">{{ num($n) }}</div><div class="text-xs muted">{{ taka($price, 0) }}</div></label>@endforeach
            </div>
            <div x-show="tab==='recharge'" x-cloak class="grid grid-cols-2 gap-2">
                <input class="input col-span-2" name="phone" placeholder="{{ __('মোবাইল নম্বর') }}" inputmode="tel" :disabled="tab!=='recharge'">
                <select class="input" name="operator" :disabled="tab!=='recharge'">@foreach(\App\Models\Topup::OPERATORS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach</select>
                <select class="input" name="connection" :disabled="tab!=='recharge'"><option value="prepaid">{{ __('প্রিপেইড') }}</option><option value="postpaid">{{ __('পোস্টপেইড') }}</option></select>
                <input class="input col-span-2" name="amount" placeholder="{{ __('টাকা (১০–৫০০০)') }}" inputmode="decimal" :disabled="tab!=='recharge'">
            </div>
            <div><label class="label">{{ __('পেমেন্ট') }}</label><select class="input" name="payment_method" x-model="pm">
                @if($gateway !== 'manual')<option value="gateway">{{ __('অনলাইনে পেমেন্ট (বিকাশ/নগদ/কার্ড)') }}</option>@endif
                <option value="bkash">{{ __('বিকাশ (TrxID দিন)') }}</option><option value="nagad">{{ __('নগদ (TrxID দিন)') }}</option><option value="rocket">{{ __('রকেট') }}</option></select></div>
            <div x-show="pm!=='gateway'" class="space-y-2"><div class="text-sm p-3 rounded-xl bg-amber-50 text-amber-900 dark:bg-amber-900/20 dark:text-amber-200 whitespace-pre-line">{{ \App\Support\Settings::platform('manual_payment_info') }}</div>
                <input class="input" name="trx_id" placeholder="{{ __('ট্রানজেকশন আইডি (TrxID)') }}"></div>
            <button class="btn btn-dark w-full">{{ __('জমা দিন') }}</button>
        </form>
    </div>
    <div class="card card-pad text-sm space-y-2"><h3 class="font-bold text-base">{{ __('কীভাবে কাজ করে') }}</h3>
        <p>• {{ __('এসএমএস প্যাকেজ বাছাই করে পেমেন্ট করুন। অনলাইন পেমেন্টে সাথে সাথে ব্যালান্স যোগ হয়; TrxID দিলে অ্যাডমিন যাচাই করে যোগ করবেন।') }}</p>
        <p>• {{ __('মোবাইল রিচার্জ অনুরোধ রেকর্ড হিসেবে থাকে; অ্যাডমিন রিচার্জ সম্পন্ন করে স্ট্যাটাস আপডেট করবেন।') }}</p>
        <p>• {{ __('প্রতিটি বাংলা এসএমএস ৭০ অক্ষর, ইংরেজি ১৬০ অক্ষর।') }}</p></div>
</div>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('বিবরণ') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('অবস্থা') }}</th></tr></thead><tbody>
@forelse($items as $t)<tr><td class="text-sm">{{ bdate($t->created_at) }}</td><td>{{ __(\App\Models\Topup::TYPES[$t->type]) }}</td>
<td class="text-sm">{{ $t->type === 'sms' ? num($t->sms_count).' '.__('এসএমএস') : ($t->type === 'recharge' ? num($t->phone).' ('.__(\App\Models\Topup::OPERATORS[$t->operator] ?? '').')' : $t->plan?->name) }} @if($t->trx_id)<div class="text-xs muted">TrxID: {{ $t->trx_id }}</div>@endif @if($t->admin_note)<div class="text-xs muted">{{ $t->admin_note }}</div>@endif</td>
<td class="text-right font-semibold">{{ taka($t->amount) }}</td><td><span class="badge {{ in_array($t->status, ['approved', 'completed', 'paid']) ? 'badge-green' : ($t->status === 'rejected' ? 'badge-red' : 'badge-amber') }}">{{ __(\App\Models\Topup::STATUS[$t->status] ?? $t->status) }}</span></td></tr>
@empty<tr><td colspan="5"><x-empty/></td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
