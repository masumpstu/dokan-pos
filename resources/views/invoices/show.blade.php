@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
@php($module = in_array($invoice->type, ['purchase', 'purchase_return']) ? 'purchases' : 'sales')
<x-page-header :title="__($invoice->typeLabel()).' — '.$invoice->number" :subtitle="bdate($invoice->invoice_date)" :back="route($module === 'purchases' ? 'ledger.purchases' : 'ledger.sales')">
    <a href="{{ route('invoices.print', [$invoice, 'auto' => 1]) }}" target="_blank" class="btn btn-dark"><x-icon name="printer" class="w-4 h-4"/> {{ __('প্রিন্ট') }}</a>
    <div class="relative" x-data="{o:false}" @click.outside="o=false"><button class="btn btn-light" @click="o=!o">{{ __('আরও') }} ▾</button>
        <div x-show="o" x-cloak class="absolute right-0 mt-1 w-60 card p-2 z-20">
            @foreach(['58mm' => 'থার্মাল ৫৮ মিমি', '80mm' => 'থার্মাল ৮০ মিমি', 'a4' => 'A4'] as $s => $l)<a class="nav-item" target="_blank" href="{{ route('invoices.print', [$invoice, 'size' => $s, 'auto' => 1]) }}">{{ __($l) }}</a>@endforeach
            <a class="nav-item" target="_blank" href="{{ route('invoices.pdf', $invoice) }}">PDF</a>
            @if($invoice->partyPhone())
                <form method="post" action="{{ route('invoices.sms', $invoice) }}">@csrf<button class="nav-item w-full">{{ __('এসএমএস-এ পাঠান') }}</button></form>
                <a class="nav-item" target="_blank" href="https://wa.me/88{{ $invoice->partyPhone() }}?text={{ rawurlencode(shop()->name.' — '.$invoice->number.' '.__('মোট').' '.taka($invoice->total).($invoice->due > 0 ? ', '.__('বাকি').' '.taka($invoice->due) : '').' '.$invoice->publicUrl()) }}">WhatsApp</a>
            @endif
            <button class="nav-item w-full" onclick="copyText('{{ $invoice->publicUrl() }}', this)">{{ __('লিংক কপি') }}</button>
            @if(in_array($invoice->type, ['sale', 'purchase']) && can_do($module.'.edit'))
                <a class="nav-item" href="{{ route('invoices.edit', $invoice) }}">{{ __('এডিট') }}</a>
                @if($invoice->status !== 'returned')<a class="nav-item" href="{{ route('invoices.return', $invoice) }}">{{ __('ফেরত নিন') }}</a>@endif
            @endif
            @if(can_do($module.'.delete'))<form method="post" action="{{ route('invoices.destroy', $invoice) }}" data-confirm="{{ __('ইনভয়েস মুছবেন? স্টক ও হিসাব আগের অবস্থায় ফিরবে।') }}">@csrf @method('delete')<button class="nav-item w-full text-rose-600">{{ __('মুছুন') }}</button></form>@endif
        </div></div>
</x-page-header>
<div class="grid lg:grid-cols-3 gap-4">
    <div class="lg:col-span-2 card overflow-x-auto">
        @if($invoice->items->count())
        <table class="tbl"><thead><tr><th>{{ __('পণ্য') }}</th><th class="text-right">{{ __('পরিমাণ') }}</th><th class="text-right">{{ __('দাম') }}</th><th class="text-right">{{ __('ছাড়') }}</th><th class="text-right">{{ __('মোট') }}</th></tr></thead><tbody>
        @foreach($invoice->items as $it)<tr><td class="font-semibold">{{ $it->name }}@if($it->warranty_until)<div class="text-xs muted">{{ __('ওয়ারেন্টি') }}: {{ bdate($it->warranty_until, false) }}</div>@endif @if($it->returned_qty > 0)<div class="text-xs text-due">{{ __('ফেরত') }}: {{ qty($it->returned_qty) }}</div>@endif</td>
            <td class="text-right">{{ qty($it->qty) }} {{ $it->unit }}</td><td class="text-right">{{ taka($it->unit_price) }}</td><td class="text-right">{{ $it->discount > 0 ? taka($it->discount) : '' }}</td><td class="text-right font-semibold">{{ taka($it->total) }}</td></tr>@endforeach
        </tbody></table>
        @else <div class="p-6 muted">{{ $invoice->note ?: __('পণ্য ছাড়া বিক্রি') }}</div> @endif
    </div>
    <div class="space-y-4">
        <div class="card card-pad space-y-1">
            <div class="flex justify-between"><span class="muted">{{ __('সাবটোটাল') }}</span><span>{{ taka($invoice->subtotal) }}</span></div>
            @if($invoice->discount > 0)<div class="flex justify-between"><span class="muted">{{ __('ছাড়') }}</span><span>-{{ taka($invoice->discount) }}</span></div>@endif
            @if($invoice->vat > 0)<div class="flex justify-between"><span class="muted">{{ __('ভ্যাট') }}</span><span>{{ taka($invoice->vat) }}</span></div>@endif
            @if($invoice->shipping > 0)<div class="flex justify-between"><span class="muted">{{ __('ডেলিভারি') }}</span><span>{{ taka($invoice->shipping) }}</span></div>@endif
            <div class="flex justify-between text-lg font-bold border-t pt-1" style="border-color:var(--line)"><span>{{ __('মোট') }}</span><span>{{ taka($invoice->total) }}</span></div>
            <div class="flex justify-between text-income"><span>{{ __('পরিশোধ') }} ({{ pay_label($invoice->payment_method) }})</span><span>{{ taka($invoice->paid) }}</span></div>
            <div class="flex justify-between text-due font-semibold"><span>{{ __('বাকি') }}</span><span>{{ taka($invoice->due) }}</span></div>
            @if($invoice->isSale() && can_do('reports.view'))<div class="flex justify-between text-sm muted pt-1"><span>{{ __('লাভ') }}</span><span>{{ taka($invoice->profit()) }}</span></div>@endif
        </div>
        <div class="card card-pad text-sm space-y-1">
            <div><span class="muted">{{ $module === 'purchases' ? __('সাপ্লায়ার') : __('কাস্টমার') }}:</span> @if($invoice->contact)<a class="font-semibold hover:underline" href="{{ route('contacts.show', $invoice->contact) }}">{{ $invoice->contact->name }}</a>@else {{ $invoice->partyName() }} @endif</div>
            @if($invoice->partyPhone())<div><span class="muted">{{ __('মোবাইল') }}:</span> {{ num($invoice->partyPhone()) }}</div>@endif
            @if($invoice->payment_ref)<div><span class="muted">{{ __('রেফারেন্স') }}:</span> {{ $invoice->payment_ref }}</div>@endif
            <div><span class="muted">{{ __('তৈরি করেছেন') }}:</span> {{ $invoice->user?->name }}</div>
            @if($invoice->status !== 'completed')<div><span class="badge badge-amber">{{ $invoice->status === 'returned' ? __('সম্পূর্ণ ফেরত') : __('আংশিক ফেরত') }}</span></div>@endif
            @if($invoice->returnOf)<div>{{ __('মূল ইনভয়েস') }}: <a class="text-primary" href="{{ route('invoices.show', $invoice->returnOf) }}">{{ $invoice->returnOf->number }}</a></div>@endif
            @foreach($invoice->returns as $r)<div>{{ __('ফেরত') }}: <a class="text-primary" href="{{ route('invoices.show', $r) }}">{{ $r->number }}</a> ({{ taka($r->total) }})</div>@endforeach
            @if($invoice->note)<div class="pt-1">{{ $invoice->note }}</div>@endif
        </div>
    </div>
</div>
@endsection
