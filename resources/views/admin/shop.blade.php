@extends('layouts.app')
@section('title', $shop->name)
@section('content')
<x-page-header :title="$shop->name" :subtitle="$shop->address" :back="route('admin.shops.index')">
    <form method="post" action="{{ route('admin.shops.enter', $shop) }}">@csrf<button class="btn btn-dark">{{ __('দোকানের প্যানেলে যান') }}</button></form>
    <a class="btn btn-light" target="_blank" href="{{ $shop->storeUrl() }}">{{ __('অনলাইন শপ') }}</a>
</x-page-header>
<div class="grid lg:grid-cols-3 gap-4">
<form method="post" action="{{ route('admin.shops.update', $shop) }}" class="card card-pad space-y-3">@csrf @method('put')
    <div><label class="label">{{ __('অবস্থা') }}</label><select class="input" name="status">@foreach(['active' => 'সক্রিয়', 'suspended' => 'স্থগিত', 'pending' => 'অপেক্ষমাণ'] as $k => $l)<option value="{{ $k }}" @selected($shop->status === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('প্যাকেজ') }}</label><select class="input" name="plan_id">@foreach($plans as $p)<option value="{{ $p->id }}" @selected($shop->plan_id === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div><label class="label">{{ __('মেয়াদ শেষ') }}</label><input class="input" type="date" name="plan_expires_at" value="{{ $shop->plan_expires_at?->toDateString() }}"></div>
    <div><label class="label">{{ __('এসএমএস যোগ/বাদ') }} ({{ __('বর্তমান') }} {{ num($shop->sms_balance) }})</label><input class="input" type="number" name="add_sms" placeholder="+100 / -50"></div>
    <div><label class="label">{{ __('কাস্টম ডোমেইন') }}</label><input class="input" name="custom_domain" value="{{ $shop->custom_domain }}"></div>
    <button class="btn btn-dark w-full">{{ __('সেভ') }}</button>
</form>
<div class="lg:col-span-2 space-y-4">
    <div class="grid grid-cols-3 gap-3"><div class="card card-pad"><div class="muted text-sm">{{ __('পণ্য') }}</div><div class="text-xl font-bold">{{ num($stats['products']) }}</div></div><div class="card card-pad"><div class="muted text-sm">{{ __('ইনভয়েস') }}</div><div class="text-xl font-bold">{{ num($stats['invoices']) }}</div></div><div class="card card-pad"><div class="muted text-sm">{{ __('মোট বিক্রি') }}</div><div class="text-xl font-bold">{{ taka($stats['sales'], 0) }}</div></div></div>
    <div class="card"><div class="p-4 font-bold">{{ __('ইউজার') }}</div><table class="tbl"><tbody>@foreach($shop->users as $u)<tr><td>{{ $u->name }}</td><td>{{ num($u->phone) }}</td><td>{{ $u->email }}</td><td>{{ $u->pivot->is_owner ? __('মালিক') : '' }}</td></tr>@endforeach</tbody></table></div>
    <div class="card"><div class="p-4 font-bold">{{ __('পেমেন্ট') }}</div><table class="tbl"><tbody>@forelse($topups as $t)<tr><td>{{ bdate($t->created_at) }}</td><td>{{ __(\App\Models\Topup::TYPES[$t->type]) }}</td><td>{{ taka($t->amount) }}</td><td>{{ __(\App\Models\Topup::STATUS[$t->status] ?? $t->status) }}</td></tr>@empty<tr><td><x-empty/></td></tr>@endforelse</tbody></table></div>
</div></div>
@endsection
