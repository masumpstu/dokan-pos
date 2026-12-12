<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $invoice->number }}</title>
@include('partials.theme')
@vite(['resources/css/app.css'])
@php($shop = $invoice->shop ?? shop())
@php($thermal = $size !== 'a4')
<style>
body{background:#fff;color:#000;--text:#000}
.paper{margin:0 auto;padding:{{ $thermal ? '2mm' : '12mm' }};width:{{ $size === '58mm' ? '58mm' : ($size === '80mm' ? '80mm' : '210mm') }};font-size:{{ $size === '58mm' ? '10.5px' : ($size === '80mm' ? '12px' : '13px') }};line-height:1.45}
.paper table{width:100%;border-collapse:collapse}.paper td,.paper th{padding:2px 0;vertical-align:top}.r{text-align:right}.c{text-align:center}
.dash{border-top:1px dashed #000;margin:4px 0}.a4 th{border-bottom:1px solid #000;text-align:left;padding:5px 4px}.a4 td{padding:5px 4px;border-bottom:1px solid #ddd}
@page{size:{{ $thermal ? $size.' auto' : 'A4' }};margin:{{ $thermal ? '0' : '8mm' }}}
@media print{.no-print{display:none!important}.paper{width:auto;padding:{{ $thermal ? '1mm' : '0' }}}}
</style></head>
<body @if($auto) onload="setTimeout(()=>print(),300)" @endif>
<div class="no-print p-3 flex flex-wrap gap-2 justify-center border-b">
    <button onclick="print()" class="btn btn-dark">🖨 {{ __('প্রিন্ট') }}</button>
    @foreach(['58mm' => '৫৮ মিমি', '80mm' => '৮০ মিমি', 'a4' => 'A4'] as $s => $l)<a href="?size={{ $s }}{{ request()->has('signature') ? '&'.http_build_query(request()->only('expires', 'signature')) : '' }}" class="btn btn-light {{ $size === $s ? 'ring-2' : '' }}">{{ $l }}</a>@endforeach
</div>
<div class="paper {{ $thermal ? '' : 'a4' }}">
    <div class="{{ $thermal ? 'c' : '' }}" style="{{ $thermal ? '' : 'display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #000;padding-bottom:8px;margin-bottom:10px' }}">
        <div>
            @if(setting('invoice_show_logo') === '1' && $shop->logo)<img src="{{ upload_url($shop->logo) }}" style="max-height:{{ $thermal ? '40px' : '60px' }};{{ $thermal ? 'margin:0 auto 4px' : '' }}" alt="">@endif
            <div style="font-size:{{ $thermal ? '1.35em' : '1.6em' }};font-weight:700">{{ $shop->name }}</div>
            @if($shop->address)<div>{{ $shop->address }}</div>@endif
            @if($shop->phone)<div>{{ __('মোবাইল') }}: {{ num($shop->phone) }}</div>@endif
            @if(setting('invoice_header'))<div style="white-space:pre-line">{{ setting('invoice_header') }}</div>@endif
        </div>
        <div class="{{ $thermal ? '' : 'r' }}">
            @if($thermal)<div class="dash"></div>@endif
            <div style="font-weight:700;font-size:1.1em">{{ __($invoice->typeLabel()) }} {{ $thermal ? '' : __('ইনভয়েস') }}</div>
            <div>{{ __('নং') }}: {{ $invoice->number }}</div><div>{{ bdate($invoice->invoice_date) }}</div>
        </div>
    </div>
    <div style="margin:4px 0">{{ in_array($invoice->type, ['purchase', 'purchase_return']) ? __('সাপ্লায়ার') : __('কাস্টমার') }}: <b>{{ $invoice->partyName() }}</b>{{ $invoice->partyPhone() ? ' · '.num($invoice->partyPhone()) : '' }}
        @if($invoice->contact?->address && !$thermal)<br>{{ $invoice->contact->address }}@endif</div>
    @if($thermal)<div class="dash"></div>@endif
    @if($invoice->items->count())
    <table><thead><tr><th style="text-align:left">{{ __('পণ্য') }}</th>@unless($thermal)<th class="r">{{ __('পরিমাণ') }}</th><th class="r">{{ __('দাম') }}</th>@endunless<th class="r">{{ __('মোট') }}</th></tr></thead><tbody>
    @foreach($invoice->items as $i => $it)
        <tr><td>{{ $thermal ? '' : num($i + 1).'. ' }}{{ $it->name }}@if($thermal)<br><span>{{ qty($it->qty) }} × {{ num(lakh_format($it->unit_price)) }}{{ $it->discount > 0 ? ' − '.num(lakh_format($it->discount)) : '' }}</span>@endif
            @if($it->serial)<br><small>SN: {{ $it->serial }}</small>@endif @if($it->warranty_until)<br><small>{{ __('ওয়ারেন্টি') }}: {{ bdate($it->warranty_until, false) }}</small>@endif</td>
            @unless($thermal)<td class="r">{{ qty($it->qty) }} {{ $it->unit }}</td><td class="r">{{ num(lakh_format($it->unit_price)) }}</td>@endunless
            <td class="r">{{ num(lakh_format($it->total)) }}</td></tr>
    @endforeach</tbody></table>
    @elseif($invoice->note)<div>{{ $invoice->note }}</div>@endif
    <div class="dash"></div>
    <table style="{{ $thermal ? '' : 'width:45%;margin-left:auto' }}">
        <tr><td>{{ __('সাবটোটাল') }}</td><td class="r">{{ taka($invoice->subtotal) }}</td></tr>
        @if($invoice->discount > 0)<tr><td>{{ __('ছাড়') }}</td><td class="r">-{{ taka($invoice->discount) }}</td></tr>@endif
        @if($invoice->vat > 0)<tr><td>{{ __('ভ্যাট') }}</td><td class="r">{{ taka($invoice->vat) }}</td></tr>@endif
        @if($invoice->shipping > 0)<tr><td>{{ __('ডেলিভারি') }}</td><td class="r">{{ taka($invoice->shipping) }}</td></tr>@endif
        <tr style="font-weight:700;font-size:1.15em"><td>{{ __('মোট') }}</td><td class="r">{{ taka($invoice->total) }}</td></tr>
        <tr><td>{{ __('পরিশোধ') }} ({{ pay_label($invoice->payment_method) }})</td><td class="r">{{ taka($invoice->paid) }}</td></tr>
        @if($invoice->due > 0)<tr style="font-weight:700"><td>{{ __('বাকি') }}</td><td class="r">{{ taka($invoice->due) }}</td></tr>@endif
        @if($invoice->contact && $invoice->isSale() && $invoice->contact->balance > 0)<tr><td>{{ __('মোট পাওনা (আগের সহ)') }}</td><td class="r">{{ taka($invoice->contact->balance) }}</td></tr>@endif
    </table>
    <div class="dash"></div>
    <div class="c" style="white-space:pre-line">{{ setting('invoice_footer') }}</div>
    @if(!$thermal)<div style="display:flex;justify-content:space-between;margin-top:50px"><span style="border-top:1px solid #000;padding-top:4px">{{ __('ক্রেতার স্বাক্ষর') }}</span><span style="border-top:1px solid #000;padding-top:4px">{{ __('বিক্রেতার স্বাক্ষর') }}</span></div>@endif
    <div class="c" style="font-size:.85em;margin-top:6px;opacity:.7">{{ \App\Support\Settings::platform('site_name') }}</div>
</div>
</body></html>
