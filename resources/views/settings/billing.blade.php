@extends('layouts.app')
@section('title', __('প্যাকেজ ও বিল'))
@section('content')
<x-page-header :title="__('প্যাকেজ ও বিল')"/>
<div class="card card-pad mb-4 flex flex-wrap gap-6"><div><div class="muted text-sm">{{ __('বর্তমান প্যাকেজ') }}</div><div class="text-xl font-bold">{{ $shop->plan?->name ?? '—' }}</div></div>
    <div><div class="muted text-sm">{{ __('মেয়াদ শেষ') }}</div><div class="text-xl font-bold {{ $shop->isExpired() ? 'text-due' : '' }}">{{ bdate($shop->plan_expires_at, false) }}</div></div>
    <div><div class="muted text-sm">{{ __('এসএমএস ব্যালান্স') }}</div><div class="text-xl font-bold">{{ num($shop->sms_balance) }}</div></div></div>
<form method="post" action="{{ route('billing.renew') }}" x-data="{pm: '{{ $gateway !== 'manual' ? 'gateway' : 'bkash' }}'}">@csrf
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">@foreach($plans as $p)
    <label class="card card-pad cursor-pointer has-[:checked]:ring-2 has-[:checked]:ring-[var(--primary)]"><input type="radio" name="plan_id" value="{{ $p->id }}" class="hidden" @checked($loop->first)>
        <div class="font-bold text-lg">{{ $p->name }}</div><div class="text-2xl font-bold" style="color:var(--primary)">{{ taka($p->price, 0) }}<span class="text-sm muted">/{{ num($p->duration_days) }} {{ __('দিন') }}</span></div>
        <ul class="text-sm mt-2 space-y-1"><li>✓ {{ $p->max_products ? num($p->max_products).' '.__('টি পণ্য') : __('আনলিমিটেড পণ্য') }}</li><li>✓ {{ $p->max_users ? num($p->max_users).' '.__('জন ইউজার') : __('আনলিমিটেড ইউজার') }}</li><li>✓ {{ num($p->free_sms) }} {{ __('ফ্রি এসএমএস') }}</li>@if($p->online_shop)<li>✓ {{ __('অনলাইন শপ') }}</li>@endif</ul></label>@endforeach</div>
<div class="card card-pad max-w-lg space-y-2">
    <select class="input" name="payment_method" x-model="pm">@if($gateway !== 'manual')<option value="gateway">{{ __('অনলাইনে পেমেন্ট') }}</option>@endif<option value="bkash">{{ __('বিকাশ') }}</option><option value="nagad">{{ __('নগদ') }}</option><option value="rocket">{{ __('রকেট') }}</option><option value="bank">{{ __('ব্যাংক') }}</option></select>
    <div x-show="pm!=='gateway'"><div class="text-sm p-3 rounded-xl bg-amber-50 text-amber-900 whitespace-pre-line mb-2">{{ \App\Support\Settings::platform('manual_payment_info') }}</div><input class="input" name="trx_id" placeholder="TrxID"></div>
    <button class="btn btn-dark w-full">{{ __('রিনিউ করুন') }}</button></div>
</form>
@if($history->count())<div class="card mt-4"><table class="tbl"><tbody>@foreach($history as $h)<tr><td>{{ bdate($h->created_at) }}</td><td>{{ $h->plan?->name }}</td><td>{{ taka($h->amount) }}</td><td><span class="badge {{ in_array($h->status, ['approved', 'completed', 'paid']) ? 'badge-green' : ($h->status === 'rejected' ? 'badge-red' : 'badge-amber') }}">{{ __(\App\Models\Topup::STATUS[$h->status] ?? $h->status) }}</span></td></tr>@endforeach</tbody></table></div>@endif
@endsection
