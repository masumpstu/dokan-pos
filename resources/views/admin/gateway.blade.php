@extends('layouts.app')
@section('title', __('পেমেন্ট গেটওয়ে'))
@section('content')
<x-page-header :title="__('পেমেন্ট গেটওয়ে')" :subtitle="__('প্যাকেজ রিনিউ ও এসএমএস কেনার অনলাইন পেমেন্ট; দোকানের নিজস্ব গেটওয়ে না থাকলে অনলাইন শপের অর্ডারেও এটি ব্যবহার হবে')"/>
<form method="post" action="{{ route('admin.gateway.save') }}" class="card card-pad max-w-3xl mb-4 space-y-3">@csrf
    @include('admin._gateway_form', ['drivers' => ['manual' => 'ম্যানুয়াল (TrxID)', 'paygate' => 'PayGate (নিজস্ব)', 'custom' => 'কাস্টম API'], 'driverName' => 'payment_gateway',
        'g' => ['driver' => $s['payment_gateway'], 'url' => $s['paygate_url'], 'secret' => $s['paygate_secret'], 'webhook_secret' => $s['paygate_webhook_secret'], 'custom' => $custom],
        'prefix' => ['url' => 'paygate_url', 'secret' => 'paygate_secret', 'webhook_secret' => 'paygate_webhook_secret', 'custom' => 'custom']])
    <button class="btn btn-dark">{{ __('সেভ') }}</button>
</form>
<div class="card overflow-x-auto"><div class="p-4 font-bold">{{ __('অনলাইন পেমেন্ট') }}</div><table class="tbl"><thead><tr><th>{{ __('রেফারেন্স') }}</th><th>{{ __('দোকান') }}</th><th>{{ __('ধরন') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('অবস্থা') }}</th></tr></thead><tbody>
@forelse($payments as $p)<tr><td>{{ $p->reference }}<div class="text-xs muted">{{ bdate($p->created_at) }} · {{ $p->gateway }} · {{ $p->scope === 'shop' ? __('দোকানের গেটওয়ে') : __('প্ল্যাটফর্ম') }}</div></td><td>{{ $p->shop?->name }}</td><td>{{ $p->payable_type === 'online_order' ? __('অনলাইন অর্ডার') : __('টপ-আপ/প্যাকেজ') }}</td>
<td class="text-right font-semibold">{{ taka($p->amount) }}</td><td><span class="badge {{ $p->status === 'paid' ? 'badge-green' : ($p->status === 'failed' ? 'badge-red' : 'badge-amber') }}">{{ $p->status }}</span></td></tr>
@empty<tr><td colspan="5"><x-empty/></td></tr>@endforelse</tbody></table><div class="p-3">{{ $payments->links() }}</div></div>
@endsection
