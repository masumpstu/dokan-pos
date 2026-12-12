@extends('layouts.app')
@section('title', __('ফেরত'))
@section('content')
<x-page-header :title="__('ফেরত নিন').' — '.$invoice->number" :back="route('invoices.show', $invoice)"/>
<form method="post" action="{{ route('invoices.return.store', $invoice) }}" class="card card-pad space-y-4">@csrf
    <table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('বিক্রি/কেনা') }}</th><th class="text-right">{{ __('আগে ফেরত') }}</th><th class="text-right">{{ __('এখন ফেরত') }}</th></tr></thead><tbody>
    @foreach($invoice->items as $it)
        @php($max = (float) $it->qty - (float) $it->returned_qty)
        <tr><td>{{ $it->name }}</td><td class="text-right">{{ qty($it->qty) }}</td><td class="text-right">{{ qty($it->returned_qty) }}</td>
        <td class="text-right"><input class="input w-24 text-right" name="lines[{{ $it->id }}]" value="0" inputmode="decimal" @disabled($max <= 0) max="{{ $max }}"></td></tr>
    @endforeach</tbody></table>
    <div class="grid md:grid-cols-2 gap-3">
        <div><label class="label">{{ __('টাকা কীভাবে সমন্বয় হবে') }}</label><select class="input" name="refund">
            <option value="cash">{{ $invoice->type === 'sale' ? __('নগদ টাকা ফেরত দিলাম') : __('নগদ টাকা ফেরত পেলাম') }}</option>
            @if($invoice->contact_id)<option value="due">{{ __('বাকির খাতায় সমন্বয়') }}</option>@endif</select></div>
        <div><label class="label">{{ __('কারণ / নোট') }}</label><input class="input" name="note"></div>
    </div>
    <button class="btn btn-dark">{{ __('ফেরত নিশ্চিত করুন') }}</button>
</form>
@endsection
