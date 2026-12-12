@extends('pdf.layout')
@section('title', __($invoice->typeLabel()).' '.$invoice->number)
@section('content')
<p>{{ __('কাস্টমার') }}: <b>{{ $invoice->partyName() }}</b> {{ $invoice->partyPhone() ? '· '.num($invoice->partyPhone()) : '' }} · {{ bdate($invoice->invoice_date) }}</p>
<table><thead><tr><th>#</th><th>{{ __('পণ্য') }}</th><th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('দাম') }}</th><th class="r">{{ __('ছাড়') }}</th><th class="r">{{ __('মোট') }}</th></tr></thead><tbody>
@foreach($invoice->items as $i => $it)<tr><td>{{ num($i + 1) }}</td><td>{{ $it->name }}</td><td class="r">{{ qty($it->qty) }} {{ $it->unit }}</td><td class="r">{{ taka($it->unit_price) }}</td><td class="r">{{ taka($it->discount) }}</td><td class="r">{{ taka($it->total) }}</td></tr>@endforeach
<tr><td colspan="5" class="r">{{ __('সাবটোটাল') }}</td><td class="r">{{ taka($invoice->subtotal) }}</td></tr>
<tr><td colspan="5" class="r">{{ __('ছাড়') }}</td><td class="r">-{{ taka($invoice->discount) }}</td></tr>
<tr><td colspan="5" class="r">{{ __('ভ্যাট') }}</td><td class="r">{{ taka($invoice->vat) }}</td></tr>
<tr class="tot"><td colspan="5" class="r">{{ __('মোট') }}</td><td class="r">{{ taka($invoice->total) }}</td></tr>
<tr><td colspan="5" class="r">{{ __('পরিশোধ') }}</td><td class="r">{{ taka($invoice->paid) }}</td></tr>
<tr class="tot"><td colspan="5" class="r">{{ __('বাকি') }}</td><td class="r">{{ taka($invoice->due) }}</td></tr>
</tbody></table>
<p class="muted">{{ setting('invoice_footer') }}</p>
@endsection
