@extends('layouts.app')
@section('title', __('বাকির খাতা'))
@section('content')
<x-page-header :title="__('বাকির খাতা')">
    @if(can_do('duebook.add'))
    <form method="post" action="{{ route('duebook.remind') }}" data-confirm="{{ __('সব পাওনাদার কাস্টমারকে তাগাদা এসএমএস পাঠাবেন?') }}">@csrf<button class="btn btn-light"><x-icon name="chat" class="w-4 h-4"/> {{ __('সবাইকে তাগাদা') }}</button></form>
    <a href="#new" class="btn btn-dark" @click.prevent="$dispatch('open-new-due')">+ {{ __('নতুন বাকি') }}</a>
    @endif
</x-page-header>
<div class="grid grid-cols-2 gap-3 mb-4">
    <a href="{{ route('duebook.index', ['tab' => 'receivable']) }}" class="stat"><div class="muted text-sm">{{ __('মোট পাবো') }} ({{ num((int) $totals->rc) }} {{ __('জন') }})</div><div class="text-2xl font-bold text-income">{{ taka($totals->rec) }}</div></a>
    <a href="{{ route('duebook.index', ['tab' => 'payable']) }}" class="stat"><div class="muted text-sm">{{ __('মোট দেবো') }} ({{ num((int) $totals->pc) }} {{ __('জন') }})</div><div class="text-2xl font-bold text-due">{{ taka($totals->pay) }}</div></a>
</div>
<div class="flex flex-wrap items-center gap-2 mb-3">
    <div class="pill-tabs">@foreach(['receivable' => 'পাবো', 'payable' => 'দেবো', 'all' => 'সব', 'history' => 'হিস্টোরি'] as $k => $l)<a href="{{ route('duebook.index', ['tab' => $k]) }}" class="{{ $tab === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
    @if($tab === 'history')
        <form class="flex flex-wrap gap-2 items-center"><input type="hidden" name="tab" value="history"><x-date-range/>
            <select class="input w-auto" name="type"><option value="">{{ __('সব ধরন') }}</option>@foreach(\App\Models\DueEntry::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach</select>
            <button class="btn btn-sm btn-dark">{{ __('দেখুন') }}</button></form>
    @else
        <form class="flex gap-2"><input type="hidden" name="tab" value="{{ $tab }}"><input class="input w-56" name="q" value="{{ request('q') }}" placeholder="{{ __('নাম বা মোবাইল') }}"></form>
    @endif
</div>
@if($tab === 'history')
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('কন্টাক্ট') }}</th><th>{{ __('ধরন') }}</th><th class="text-right">{{ __('পাবো') }}</th><th class="text-right">{{ __('দেবো') }}</th><th class="text-right">{{ __('ব্যালান্স') }}</th><th></th></tr></thead><tbody>
@forelse($entries as $e)<tr><td class="text-sm whitespace-nowrap">{{ bdate($e->entry_date) }}</td><td><a class="hover:underline font-semibold" href="{{ route('contacts.show', $e->contact) }}">{{ $e->contact?->name }}</a></td>
    <td>{{ __(\App\Models\DueEntry::TYPES[$e->type] ?? $e->type) }}<div class="text-xs muted">{{ $e->note }}</div></td>
    <td class="text-right text-income">{{ $e->amount > 0 ? taka($e->amount) : '' }}</td><td class="text-right text-due">{{ $e->amount < 0 ? taka(abs($e->amount)) : '' }}</td><td class="text-right">{{ taka($e->balance_after) }}</td>
    <td>@if(in_array($e->type, ['received', 'gave', 'new_due']) && can_do('duebook.delete'))<form method="post" action="{{ route('duebook.entry.destroy', $e) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="text-rose-600 text-sm">✕</button></form>@endif</td></tr>
@empty<tr><td colspan="7"><x-empty/></td></tr>@endforelse</tbody></table></div>
<div class="mt-4">{{ $entries->links() }}</div>
@else
<div class="grid md:grid-cols-2 gap-3">
@forelse($contacts as $c)
    <div class="card card-pad flex items-center gap-3">
        <a href="{{ route('contacts.show', $c) }}" class="flex-1 min-w-0"><div class="font-semibold truncate">{{ $c->name }}</div><div class="text-sm muted">{{ __(\App\Models\Contact::TYPES[$c->type]) }} · {{ num($c->phone) }}</div></a>
        <div class="text-right"><div class="font-bold {{ $c->balance > 0 ? 'text-income' : 'text-due' }}">{{ taka(abs($c->balance)) }}</div><div class="text-xs muted">{{ $c->balanceLabel() }}</div></div>
        <div class="flex flex-col gap-1">
            <a href="{{ route('duebook.contact', [$c, 'action' => $c->balance > 0 ? 'received' : 'gave']) }}" class="btn btn-sm {{ $c->balance > 0 ? 'btn-green' : 'btn-red' }}">{{ $c->balance > 0 ? __('পেয়েছি') : __('দিয়েছি') }}</a>
            @if($c->balance > 0 && $c->phone)<form method="post" action="{{ route('duebook.remind') }}">@csrf<input type="hidden" name="contact_id" value="{{ $c->id }}"><button class="btn btn-sm btn-light w-full">{{ __('তাগাদা') }}</button></form>@endif
        </div>
    </div>
@empty <div class="md:col-span-2 card"><x-empty icon="book" :text="__('কোনো বাকি নেই')"/></div> @endforelse
</div>
<div class="mt-4">{{ $contacts->links() }}</div>
@endif

{{-- New due (new or existing contact) --}}
<div x-data="{o:false, q:'', res:[], c:null, async find(){ if(!this.q){this.res=[];return} this.res = await (await fetch('{{ route('contacts.search') }}?type=customer&q='+encodeURIComponent(this.q))).json(); const s = await (await fetch('{{ route('contacts.search') }}?type=supplier&q='+encodeURIComponent(this.q))).json(); this.res = this.res.concat(s) }}"
     @open-new-due.window="o=true" x-show="o" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="o=false">
    <form method="post" action="{{ route('duebook.entry') }}" class="card card-pad w-full max-w-md space-y-3">@csrf
        <h3 class="font-bold text-lg">{{ __('নতুন বাকি') }}</h3>
        <input type="hidden" name="contact_id" :value="c?.id">
        <template x-if="c"><div class="flex justify-between p-2 border rounded-xl" style="border-color:var(--line)"><span x-text="c.name"></span><button type="button" @click="c=null">✕</button></div></template>
        <div x-show="!c" class="relative"><input class="input" name="name" x-model="q" @input.debounce.250ms="find()" placeholder="{{ __('কন্টাক্ট খুঁজুন বা নতুন নাম লিখুন') }}">
            <div x-show="res.length" class="absolute z-10 left-0 right-0 card mt-1 max-h-48 overflow-y-auto"><template x-for="r in res"><button type="button" class="block w-full text-left px-3 py-2 hover:bg-black/5" @click="c=r;res=[]" x-text="r.name+' '+bn(r.phone||'')"></button></template></div>
            <div class="grid grid-cols-2 gap-2 mt-2"><input class="input" name="phone" placeholder="{{ __('মোবাইল (নতুন হলে)') }}"><select class="input" name="contact_type"><option value="customer">{{ __('কাস্টমার') }}</option><option value="supplier">{{ __('সাপ্লায়ার') }}</option></select></div></div>
        <select class="input" name="action"><option value="new_receivable">{{ __('আমি পাবো (সে নিয়েছে)') }}</option><option value="new_payable">{{ __('আমি দেবো (আমি নিয়েছি)') }}</option></select>
        <input class="input text-xl" name="amount" inputmode="decimal" required placeholder="{{ __('টাকা') }}">
        <input class="input" type="datetime-local" name="entry_date"><input class="input" name="note" placeholder="{{ __('নোট') }}">
        <label class="flex gap-2 items-center text-sm"><input type="checkbox" name="sms" value="1"> {{ __('এসএমএস পাঠান') }}</label>
        <button class="btn btn-dark w-full">{{ __('সেভ') }}</button>
    </form>
</div>
@endsection
