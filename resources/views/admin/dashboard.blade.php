@extends('layouts.app')
@section('title', __('সুপার অ্যাডমিন'))
@section('content')
<x-page-header :title="__('সুপার অ্যাডমিন ড্যাশবোর্ড')"/>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
@foreach([['admin.shops.index', 'মোট দোকান', num($stats['shops']), ''], ['admin.shops.index', 'সক্রিয় দোকান', num($stats['active']), 'text-income'], ['admin.shops.index', 'মেয়াদ শেষ', num($stats['expired']), 'text-due'], ['admin.shops.index', 'ইউজার', num($stats['users']), ''],
          ['admin.payments.index', 'মোট আয়', taka($stats['revenue'], 0), 'text-income'], ['admin.payments.index', 'এই মাসের আয়', taka($stats['month_revenue'], 0), 'text-income'], ['admin.payments.index', 'অপেক্ষমাণ পেমেন্ট', num($stats['pending']), 'text-due'], ['admin.sms.index', 'আজ এসএমএস', num($stats['sms_today']), '']] as [$r, $l, $v, $c])
    <a href="{{ route($r) }}" class="stat"><div class="muted text-sm">{{ __($l) }}</div><div class="text-2xl font-bold {{ $c }}">{{ $v }}</div></a>
@endforeach
</div>
<div class="grid lg:grid-cols-2 gap-4">
<div class="card"><div class="p-4 font-bold">{{ __('নতুন দোকান') }}</div><table class="tbl"><tbody>@foreach($recentShops as $s)<tr><td><a class="font-semibold hover:underline" href="{{ route('admin.shops.show', $s) }}">{{ $s->name }}</a><div class="text-xs muted">{{ $s->owner?->name }} · {{ num($s->phone) }}</div></td><td>{{ $s->plan?->name }}</td><td class="text-sm">{{ bdate($s->created_at, false) }}</td></tr>@endforeach</tbody></table></div>
<div class="card"><div class="p-4 font-bold">{{ __('অপেক্ষমাণ পেমেন্ট') }}</div><table class="tbl"><tbody>@forelse($pending as $t)<tr><td>{{ $t->shopRel?->name }}<div class="text-xs muted">{{ __(\App\Models\Topup::TYPES[$t->type]) }} · {{ $t->trx_id }}</div></td><td class="text-right font-semibold">{{ taka($t->amount) }}</td><td><a class="btn btn-sm btn-light" href="{{ route('admin.payments.index', ['status' => 'pending']) }}">→</a></td></tr>@empty<tr><td><x-empty/></td></tr>@endforelse</tbody></table></div>
</div>
@endsection
