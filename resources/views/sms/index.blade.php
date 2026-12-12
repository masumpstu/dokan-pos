@extends('layouts.app')
@section('title', __('এসএমএস মার্কেটিং'))
@section('content')
<x-page-header :title="__('এসএমএস মার্কেটিং')">
    <span class="badge badge-blue px-3 py-1.5 text-sm">{{ __('এসএমএস ব্যালান্স') }}: {{ num(shop()->sms_balance) }}</span>
    @if(can_do('topup.add'))<a href="{{ route('topup.index') }}" class="btn btn-dark">+ {{ __('এসএমএস কিনুন') }}</a>@endif
</x-page-header>
<div class="grid lg:grid-cols-5 gap-4">
<form method="post" action="{{ route('sms.send') }}" class="lg:col-span-3 card card-pad space-y-3" x-data="{msg:'', sel:[], all: @js($contacts->pluck('id')),
      get unicode(){ return /[^\x00-\x7F]/.test(this.msg) }, get seg(){ const l=this.msg.length, s=this.unicode?70:160, m=this.unicode?67:153; return l<=s?1:Math.ceil(l/m) }}">@csrf
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="pill-tabs">@foreach(['customer' => 'কাস্টমার', 'supplier' => 'সাপ্লায়ার', 'employee' => 'কর্মচারী'] as $k => $l)<a href="{{ route('sms.index', ['type' => $k]) }}" class="{{ $type === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
        <a href="{{ route('sms.index', ['type' => $type, 'due' => request('due') ? null : 1]) }}" class="text-sm {{ request('due') ? 'font-bold text-due' : 'text-primary' }}">{{ __('শুধু বাকিদার') }}</a>
    </div>
    <div class="border rounded-xl max-h-72 overflow-y-auto" style="border-color:var(--line)">
        <label class="flex items-center gap-2 p-2 border-b font-semibold sticky top-0" style="background:var(--surface);border-color:var(--line)"><input type="checkbox" @change="sel = $event.target.checked ? [...all] : []" :checked="sel.length && sel.length===all.length"> {{ __('সব বাছাই') }} (<span x-text="bn(sel.length)"></span>/{{ num($contacts->count()) }})</label>
        @forelse($contacts as $c)<label class="flex items-center gap-2 px-2 py-1.5 hover:bg-black/5"><input type="checkbox" name="contacts[]" value="{{ $c->id }}" x-model.number="sel"> <span class="flex-1">{{ $c->name }}</span><span class="muted text-sm">{{ num($c->phone) }}</span>@if($c->balance > 0)<span class="text-xs text-due">{{ taka($c->balance, 0) }}</span>@endif</label>
        @empty<div class="p-4 muted text-sm">{{ __('মোবাইল নম্বরসহ কোনো কন্টাক্ট নেই') }}</div>@endforelse
    </div>
    <div><label class="label">{{ __('অন্য নম্বর (কমা দিয়ে)') }}</label><input class="input" name="numbers" placeholder="017..., 018..."></div>
    <div><div class="flex justify-between"><label class="label">{{ __('মেসেজ') }}</label><span class="text-xs muted"><span x-text="bn(msg.length)"></span> {{ __('অক্ষর') }} · <span x-text="bn(seg)"></span> {{ __('এসএমএস') }}</span></div>
        <textarea class="input" rows="4" name="message" x-model="msg" required></textarea>
        <div class="text-xs muted mt-1">{{ __('ব্যবহার করুন') }}: {name} {{ __('নাম') }}, {due} {{ __('বাকি') }}, {shop} {{ __('দোকানের নাম') }}</div>
        @if($templates->count())<div class="flex flex-wrap gap-1 mt-2">@foreach($templates as $t)<button type="button" class="badge badge-gray" @click="msg = @js($t->body)">{{ $t->name }}</button>@endforeach</div>@endif
        <div class="flex flex-wrap gap-1 mt-1">@foreach(['ঈদ অফার' => 'ঈদ মোবারক! {shop}-এ সব পণ্যে ১০% ছাড়। আজই আসুন।', 'বাকির তাগাদা' => 'প্রিয় {name}, {shop}-এ আপনার বাকি {due}। দ্রুত পরিশোধের অনুরোধ রইলো।', 'নতুন পণ্য' => '{shop}-এ নতুন পণ্য এসেছে! আজই দেখে যান।'] as $l => $b)<button type="button" class="badge badge-blue" @click="msg = @js($b)">{{ __($l) }}</button>@endforeach</div>
    </div>
    <button class="btn btn-dark w-full">{{ __('এসএমএস পাঠান') }}</button>
</form>
<div class="lg:col-span-2 space-y-4">
    <form method="post" action="{{ route('sms.templates.store') }}" class="card card-pad space-y-2">@csrf<h3 class="font-bold">{{ __('নতুন টেমপ্লেট') }}</h3>
        <input class="input" name="name" placeholder="{{ __('নাম') }}" required><textarea class="input" name="body" rows="3" required></textarea><button class="btn btn-light w-full">{{ __('সেভ') }}</button>
        @foreach($templates as $t)<div class="flex justify-between text-sm border-t pt-1" style="border-color:var(--line)"><span>{{ $t->name }}</span></div>@endforeach</form>
    <div class="card"><div class="p-4 font-bold">{{ __('এসএমএস হিস্টোরি') }}</div>
        <table class="tbl"><tbody>@forelse($logs as $l)<tr><td class="text-sm"><div class="font-semibold">{{ num($l->phone) }} <span class="badge {{ $l->status === 'sent' ? 'badge-green' : 'badge-red' }}">{{ $l->status === 'sent' ? __('গেছে') : __('ব্যর্থ') }}</span></div><div class="muted text-xs line-clamp-2">{{ $l->message }}</div></td><td class="text-xs muted whitespace-nowrap">{{ bdate($l->created_at) }}</td></tr>
        @empty<tr><td><x-empty icon="chat"/></td></tr>@endforelse</tbody></table><div class="p-3">{{ $logs->links() }}</div></div>
</div>
</div>
@endsection
