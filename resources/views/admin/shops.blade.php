@extends('layouts.app')
@section('title', __('দোকানসমূহ'))
@section('content')
<x-page-header :title="__('দোকানসমূহ')"/>
<form class="flex flex-wrap gap-2 mb-3"><input class="input w-64" name="q" value="{{ request('q') }}" placeholder="{{ __('নাম / মোবাইল') }}">
<div class="pill-tabs">@foreach(['' => 'সব', 'active' => 'সক্রিয়', 'expired' => 'মেয়াদ শেষ', 'suspended' => 'স্থগিত'] as $k => $l)<a href="{{ route('admin.shops.index', ['status' => $k]) }}" class="{{ request('status', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div></form>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('দোকান') }}</th><th>{{ __('মালিক') }}</th><th>{{ __('প্যাকেজ') }}</th><th>{{ __('মেয়াদ') }}</th><th>{{ __('এসএমএস') }}</th><th>{{ __('অবস্থা') }}</th></tr></thead><tbody>
@foreach($shops as $s)<tr><td><a class="font-semibold hover:underline" href="{{ route('admin.shops.show', $s) }}">{{ $s->name }}</a><div class="text-xs muted">{{ $s->slug }} · {{ num($s->users_count) }} {{ __('ইউজার') }}</div></td>
<td>{{ $s->owner?->name }}<div class="text-xs muted">{{ num($s->owner?->phone) }}</div></td><td>{{ $s->plan?->name }}</td><td class="{{ $s->isExpired() ? 'text-due' : '' }}">{{ bdate($s->plan_expires_at, false) }}</td><td>{{ num($s->sms_balance) }}</td>
<td><span class="badge {{ $s->status === 'active' ? 'badge-green' : 'badge-red' }}">{{ __(['active' => 'সক্রিয়', 'suspended' => 'স্থগিত', 'pending' => 'অপেক্ষমাণ'][$s->status]) }}</span></td></tr>@endforeach
</tbody></table></div><div class="mt-4">{{ $shops->links() }}</div>
@endsection
