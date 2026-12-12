@extends('layouts.app')
@section('title', __('প্রিন্টার সেটিং'))
@section('content')
<x-page-header :title="__('প্রিন্টার সেটিং')"/>
<form method="post" action="{{ route('settings.printer.save') }}" class="grid lg:grid-cols-2 gap-4" x-data="{t:'{{ $s['printer_type'] }}', h:@js($s['invoice_header']), f:@js($s['invoice_footer']), logo: {{ $s['invoice_show_logo'] === '1' ? 'true' : 'false' }}}">@csrf
    <div class="card card-pad space-y-3">
        <label class="label">{{ __('ডিফল্ট প্রিন্টার') }}</label>
        <div class="grid grid-cols-3 gap-2">@foreach(['58mm' => 'থার্মাল ৫৮ মিমি', '80mm' => 'থার্মাল ৮০ মিমি', 'a4' => 'A4 পেইজ'] as $k => $l)<label class="p-3 border rounded-xl text-center cursor-pointer" style="border-color:var(--line)" :class="t==='{{ $k }}' && 'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" name="printer_type" value="{{ $k }}" x-model="t">{{ __($l) }}</label>@endforeach</div>
        <label class="flex items-center gap-2"><input type="checkbox" name="invoice_show_logo" value="1" x-model="logo"> {{ __('ইনভয়েসে লোগো দেখান') }}</label>
        <div><label class="label">{{ __('ইনভয়েস হেডার (যেমন: ট্রেড লাইসেন্স, BIN)') }}</label><textarea class="input" rows="2" name="invoice_header" x-model="h"></textarea></div>
        <div><label class="label">{{ __('ইনভয়েস ফুটার') }}</label><textarea class="input" rows="2" name="invoice_footer" x-model="f"></textarea></div>
        <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
        <p class="text-xs muted">{{ __('টিপস: থার্মাল প্রিন্টারে ব্রাউজারের প্রিন্ট ডায়ালগে Margin "None" ও Scale 100% দিন।') }}</p>
    </div>
    <div class="card card-pad"><div class="label">{{ __('প্রিভিউ') }}</div>
        <div class="mx-auto bg-white text-black p-3 border text-xs" :style="'width:' + (t==='58mm' ? '220px' : (t==='80mm' ? '300px' : '100%'))">
            <div class="text-center"><template x-if="logo && {{ shop()->logo ? 'true' : 'false' }}"><img src="{{ upload_url(shop()->logo) }}" class="h-8 mx-auto"></template>
                <div class="font-bold text-base">{{ shop()->name }}</div><div>{{ shop()->address }}</div><div class="whitespace-pre-line" x-text="h"></div></div>
            <div class="border-t border-dashed border-black my-1"></div>
            <div class="flex justify-between"><span>{{ __('চাল') }} ২ × ৭০</span><span>১৪০.০০</span></div><div class="flex justify-between"><span>{{ __('ডাল') }} ১ × ১২০</span><span>১২০.০০</span></div>
            <div class="border-t border-dashed border-black my-1"></div><div class="flex justify-between font-bold"><span>{{ __('মোট') }}</span><span>৳২৬০.০০</span></div>
            <div class="text-center mt-1 whitespace-pre-line" x-text="f"></div></div></div>
</form>
@endsection
