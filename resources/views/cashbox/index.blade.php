@extends('layouts.app')
@section('title', __('ক্যাশবক্স'))
@section('content')
<x-page-header :title="__('ক্যাশবক্স')" :subtitle="bdate($from, false).' — '.bdate($to, false)">
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-light"><x-icon name="download" class="w-4 h-4"/> Excel</a>
    @if(can_do('cashbox.add'))
    <button class="btn btn-green" @click="$dispatch('cash', 'in')"><x-icon name="arrow-in" class="w-4 h-4"/> {{ __('ক্যাশ ইন') }}</button>
    <button class="btn btn-red" @click="$dispatch('cash', 'out')"><x-icon name="arrow-out" class="w-4 h-4"/> {{ __('ক্যাশ আউট') }}</button>
    @endif
</x-page-header>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <div class="card card-pad" style="background:var(--primary);color:#fff;border:0"><div class="text-sm opacity-80">{{ __('বর্তমান ক্যাশ ব্যালান্স') }}</div><div class="text-2xl font-bold">{{ taka($balance) }}</div>
        <div class="text-xs opacity-80 mt-1">@foreach($byMethod as $m => $b){{ pay_label($m) }}: {{ taka($b, 0) }} &nbsp;@endforeach</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('ক্যাশ ইন') }}</div><div class="text-xl font-bold text-income">{{ taka($sum->i) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('ক্যাশ আউট') }}</div><div class="text-xl font-bold text-due">{{ taka($sum->o) }}</div></div>
    <div class="card card-pad"><div class="muted text-sm">{{ __('লেনদেন') }}</div><div class="text-xl font-bold">{{ num($sum->c) }}</div><div class="text-xs muted">{{ __('নিট') }}: {{ taka($sum->i - $sum->o) }}</div></div>
</div>
<x-period-filter default="today">
    <select class="input w-auto" name="direction" onchange="this.form.submit()"><option value="">{{ __('ইন ও আউট') }}</option><option value="in" @selected(request('direction') === 'in')>{{ __('ক্যাশ ইন') }}</option><option value="out" @selected(request('direction') === 'out')>{{ __('ক্যাশ আউট') }}</option></select>
    <select class="input w-auto" name="source" onchange="this.form.submit()"><option value="">{{ __('সব উৎস') }}</option>@foreach(\App\Models\CashTransaction::SOURCES as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ __($l) }}</option>@endforeach</select>
</x-period-filter>
<div class="card overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('উৎস') }}</th><th>{{ __('তারিখ ও সময়') }}</th><th>{{ __('ধরন') }}</th><th>{{ __('নোট') }}</th><th class="text-right">{{ __('টাকা') }}</th><th></th></tr></thead><tbody>
@forelse($txns as $t)
<tr><td><span class="badge badge-gray">{{ __(\App\Models\CashTransaction::SOURCES[$t->source] ?? $t->source) }}</span></td><td class="text-sm whitespace-nowrap">{{ bdate($t->txn_date) }}</td>
    <td><span class="badge {{ $t->direction === 'in' ? 'badge-green' : 'badge-red' }}">{{ $t->direction === 'in' ? __('ইন') : __('আউট') }}</span> <span class="text-xs muted">{{ pay_label($t->payment_method) }}</span></td>
    <td class="text-sm">{{ $t->note }}@if($t->contact)<div class="text-xs muted">{{ $t->contact->name }}</div>@endif</td>
    <td class="text-right font-bold {{ $t->direction === 'in' ? 'text-income' : 'text-due' }}">{{ $t->direction === 'in' ? '+' : '−' }}{{ taka($t->amount) }}</td>
    <td>@if($t->source === 'manual' && can_do('cashbox.delete'))<form method="post" action="{{ route('cashbox.destroy', $t) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="text-rose-600 text-sm">✕</button></form>@elseif($t->reference_type === 'invoice' || $t->reference_type === \App\Models\Invoice::class)<a class="text-sm text-primary" href="{{ route('invoices.show', $t->reference_id) }}">→</a>@endif</td></tr>
@empty <tr><td colspan="6"><x-empty icon="cash"/></td></tr> @endforelse
</tbody></table></div>
<div class="mt-4">{{ $txns->links() }}</div>
<div x-data="{d:null}" @cash.window="d=$event.detail" x-show="d" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="d=null">
    <form method="post" action="{{ route('cashbox.store') }}" class="card card-pad w-full max-w-sm space-y-3">@csrf <input type="hidden" name="direction" :value="d">
        <h3 class="font-bold text-lg" x-text="d==='in' ? '{{ __('ক্যাশ ইন') }}' : '{{ __('ক্যাশ আউট') }}'"></h3>
        <input class="input text-2xl" name="amount" inputmode="decimal" required placeholder="{{ __('টাকা') }}">
        <input class="input" name="note" required placeholder="{{ __('নোট (যেমন: মালিক টাকা দিলেন / ব্যাংকে জমা)') }}">
        <div class="grid grid-cols-2 gap-2"><select class="input" name="payment_method">@foreach(['cash', 'bkash', 'nagad', 'bank'] as $m)<option value="{{ $m }}">{{ pay_label($m) }}</option>@endforeach</select><input class="input" type="datetime-local" name="txn_date"></div>
        <button class="btn btn-dark w-full">{{ __('সেভ') }}</button>
    </form>
</div>
@endsection
