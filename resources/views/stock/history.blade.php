@extends('layouts.app')
@section('title', __('স্টক হিস্টোরি'))
@section('content')
<x-page-header :title="__('স্টক হিস্টোরি').($product ? ' — '.$product->name : '')" :subtitle="$product ? __('বর্তমান স্টক').': '.qty($product->stock).' '.$product->unit : null" :back="route('stock.index')"/>
<form class="card card-pad mb-4 flex flex-wrap gap-2 items-center">
    @if($product)<input type="hidden" name="product" value="{{ $product->id }}">@endif
    <select class="input w-auto" name="type"><option value="">{{ __('সব ধরন') }}</option>@foreach(\App\Models\StockMovement::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach</select>
    <x-date-range/><button class="btn btn-dark">{{ __('ফিল্টার') }}</button>
</form>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('পণ্য') }}</th><th>{{ __('ধরন') }}</th><th class="text-right">{{ __('ইন') }}</th><th class="text-right">{{ __('আউট') }}</th><th class="text-right">{{ __('ব্যালান্স') }}</th><th>{{ __('নোট') }}</th></tr></thead><tbody>
@forelse($moves as $m)
<tr><td class="whitespace-nowrap">{{ bdate($m->created_at) }}</td><td>{{ $m->product?->name }}{{ $m->variant ? ' — '.$m->variant->name : '' }}</td>
<td><span class="badge {{ $m->qty >= 0 ? 'badge-green' : 'badge-red' }}">{{ __(\App\Models\StockMovement::TYPES[$m->type] ?? $m->type) }}</span></td>
<td class="text-right text-income">{{ $m->qty > 0 ? qty($m->qty) : '' }}</td><td class="text-right text-due">{{ $m->qty < 0 ? qty(abs($m->qty)) : '' }}</td>
<td class="text-right font-semibold">{{ qty($m->balance_after) }}</td><td class="text-sm muted">{{ $m->note }} @if($m->user)· {{ $m->user->name }}@endif</td></tr>
@empty <tr><td colspan="7"><x-empty/></td></tr> @endforelse
</tbody></table></div>
<div class="mt-4">{{ $moves->links() }}</div>
@endsection
