@extends('layouts.app')
@section('title', __('পেমেন্ট ও টপ-আপ'))
@section('content')
<x-page-header :title="__('পেমেন্ট ও টপ-আপ')"/>
<div class="flex flex-wrap gap-2 mb-3">
<div class="pill-tabs">@foreach(['' => 'সব', 'pending' => 'অপেক্ষমাণ', 'approved' => 'অনুমোদিত', 'paid' => 'পরিশোধিত', 'completed' => 'সম্পন্ন', 'rejected' => 'বাতিল'] as $k => $l)<a href="{{ request()->fullUrlWithQuery(['status' => $k ?: null]) }}" class="{{ request('status', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
<div class="pill-tabs">@foreach(['' => 'সব ধরন'] + \App\Models\Topup::TYPES as $k => $l)<a href="{{ request()->fullUrlWithQuery(['type' => $k ?: null]) }}" class="{{ request('type', '') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div></div>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('দোকান') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('বিবরণ') }}</th><th class="text-right">{{ __('টাকা') }}</th><th>{{ __('পেমেন্ট') }}</th><th>{{ __('অবস্থা') }}</th><th></th></tr></thead><tbody>
@forelse($items as $t)<tr><td><a class="hover:underline" href="{{ route('admin.shops.show', $t->shop_id) }}">{{ $t->shopRel?->name }}</a><div class="text-xs muted">{{ bdate($t->created_at) }}</div></td>
<td>{{ __(\App\Models\Topup::TYPES[$t->type]) }}</td><td class="text-sm">{{ $t->type === 'sms' ? num($t->sms_count).' SMS' : ($t->type === 'recharge' ? num($t->phone).' · '.($t->operator).' · '.$t->connection : $t->plan?->name) }}</td>
<td class="text-right font-semibold">{{ taka($t->amount) }}</td><td class="text-sm">{{ $t->payment_method }} · {{ $t->gateway }}<div class="text-xs">{{ $t->trx_id ?: $t->gateway_ref }}</div></td>
<td><span class="badge {{ in_array($t->status, ['approved', 'completed', 'paid']) ? 'badge-green' : ($t->status === 'rejected' ? 'badge-red' : 'badge-amber') }}">{{ __(\App\Models\Topup::STATUS[$t->status] ?? $t->status) }}</span></td>
<td class="whitespace-nowrap">@if($t->status === 'pending' || ($t->type === 'recharge' && $t->status === 'paid'))<form method="post" action="{{ route('admin.payments.process', $t->id) }}" class="flex gap-1">@csrf<input class="input py-1 text-xs w-28" name="admin_note" placeholder="{{ __('নোট') }}">
    @if($t->status === 'pending')<button name="action" value="approve" class="btn btn-sm btn-green">✓</button>@endif
    @if($t->type === 'recharge')<button name="action" value="complete" class="btn btn-sm btn-light" title="{{ __('রিচার্জ সম্পন্ন') }}">⚡</button>@endif
    @if($t->status === 'pending')<button name="action" value="reject" class="btn btn-sm btn-red">✕</button>@endif</form>@endif</td></tr>
@empty<tr><td colspan="7"><x-empty/></td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
