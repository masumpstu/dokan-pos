@extends('layouts.app')
@section('title', __('ড্যাশবোর্ড'))
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div><h1 class="text-xl md:text-2xl font-bold">{{ __('স্বাগতম') }}, {{ auth()->user()->name }}</h1><div class="muted text-sm">{{ bdate(now(), false) }}@if(setting('show_bangla_year') !== '1' && numeral_mode() === 'bn') · {{ \App\Support\BanglaDate::banglaString(now()) }}@endif</div></div>
    @if(shop()->plan_expires_at && shop()->plan_expires_at->diffInDays(now(), true) <= 5 && !shop()->isExpired())
        <a href="{{ Route::has('billing.index') ? route('billing.index') : '#' }}" class="badge badge-amber px-3 py-1.5">{{ __('প্যাকেজের মেয়াদ শেষ হবে') }} {{ bdate(shop()->plan_expires_at, false) }}</a>
    @endif
</div>

{{-- Quick actions --}}
<div class="grid grid-cols-3 gap-3 mb-4">
    @if(can_do('purchases.add'))<a href="{{ route('purchase.create') }}" class="stat text-center"><span class="ico bg-blue-600 w-12 h-12 mx-auto mb-1"><x-icon name="bag"/></span><div class="font-bold">{{ __('কিনুন') }}</div></a>@endif
    @if(can_do('sales.add'))<a href="{{ route('pos.index') }}" class="stat text-center"><span class="ico bg-emerald-600 w-12 h-12 mx-auto mb-1"><x-icon name="cart"/></span><div class="font-bold">{{ __('বিক্রি করুন') }}</div></a>
    <a href="{{ route('quick-sell.create') }}" class="stat text-center"><span class="ico bg-amber-500 w-12 h-12 mx-auto mb-1"><x-icon name="bolt"/></span><div class="font-bold">{{ __('দ্রুত বিক্রি') }}</div></a>@endif
</div>

@if($d)
<div class="card card-pad mb-4 flex flex-wrap items-center justify-between gap-3" style="background:linear-gradient(120deg,var(--primary),color-mix(in srgb,var(--primary) 60%,#000));color:#fff;border:0">
    <div><div class="opacity-80 text-sm">{{ __('ক্যাশ ব্যালান্স') }}</div><div class="text-3xl font-bold">{{ taka($d['cash_balance']) }}</div></div>
    <a href="{{ route('cashbox.index') }}" class="btn bg-white/15 text-white hover:bg-white/25">{{ __('ক্যাশবক্স') }} →</a>
</div>
<div class="flex flex-wrap items-center gap-2 mb-3">
    <div class="pill-tabs">@foreach(['today' => 'আজ', 'week' => 'সপ্তাহ', 'month' => 'মাস', 'year' => 'বছর', 'all' => 'সব সময়'] as $k => $l)<a href="{{ route('dashboard', ['period' => $k]) }}" class="{{ $period === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach</div>
    <a href="{{ request()->fullUrl() }}" class="btn btn-sm btn-light" title="{{ __('রিফ্রেশ') }}"><x-icon name="refresh" class="w-4 h-4"/></a>
</div>
<div class="grid grid-cols-2 gap-3 mb-4">
    @php($cards = [
        ['ledger.sales', 'বিক্রি', $d['sales'], 'text-income', 'cart', 'bg-emerald-500', num($d['sale_count']).' '.__('টি বিক্রি').' · '.__('লাভ').' '.taka($d['gross_profit'], 0)],
        ['ledger.purchases', 'কেনা', $d['purchases'], 'text-purchase', 'bag', 'bg-blue-600', null],
        ['expenses.index', 'খরচ', $d['expenses'], 'text-due', 'wallet', 'bg-red-500', null],
        ['stock.index', 'মোট স্টক মূল্য', $d['stock_value'], 'text-income', 'layers', 'bg-teal-500', __('ক্রয় মূল্যে')],
        ['duebook.index', 'মোট পাবো', $d['receivable'], 'text-income', 'arrow-in', 'bg-green-600', __('কাস্টমারের কাছে বাকি')],
        ['duebook.index', 'মোট দেবো', $d['payable'], 'text-due', 'arrow-out', 'bg-rose-500', __('সাপ্লায়ারের পাওনা')],
    ])
    @foreach($cards as [$r, $l, $v, $cls, $icon, $bg, $sub])
        <a href="{{ route($r, $r === 'duebook.index' ? ['tab' => $l === 'মোট দেবো' ? 'payable' : 'receivable'] : (in_array($r, ['stock.index']) ? [] : ['period' => $period])) }}" class="stat flex items-center gap-3">
            <span class="ico {{ $bg }} w-11 h-11"><x-icon :name="$icon"/></span>
            <div class="min-w-0"><div class="muted text-sm">{{ __($l) }}</div><div class="text-lg md:text-2xl font-bold {{ $cls }} truncate">{{ taka($v, 0) }}</div>@if($sub)<div class="text-xs muted truncate">{{ $sub }}</div>@endif</div>
        </a>
    @endforeach
</div>
<div class="grid lg:grid-cols-3 gap-4 mb-4">
    <div class="card card-pad lg:col-span-2">
        <div class="flex justify-between items-center mb-2"><h3 class="font-bold">{{ __('বিক্রি বনাম কেনা') }}</h3><span class="text-xs muted">{{ $period === 'today' ? __('শেষ ৭ দিন') : __(\App\Support\Period::LABELS[$period]) }}</span></div>
        <div class="h-64"><canvas id="salesChart"></canvas></div>
    </div>
    <div class="card card-pad">
        <h3 class="font-bold mb-2">{{ __('সবচেয়ে বেশি বিক্রি') }}</h3>
        @forelse($top as $t)<div class="flex justify-between py-1.5 border-b text-sm" style="border-color:var(--line)"><span class="truncate">{{ $t->name }}</span><span class="font-semibold whitespace-nowrap">{{ qty($t->q) }} · {{ taka($t->amount, 0) }}</span></div>
        @empty<div class="muted text-sm py-6 text-center">{{ __('এই সময়ে বিক্রি নেই') }}</div>@endforelse
    </div>
</div>
@endif
<div class="grid lg:grid-cols-2 gap-4">
    @if($recent->count())
    <div class="card"><div class="p-4 flex justify-between"><h3 class="font-bold">{{ __('সাম্প্রতিক বিক্রি') }}</h3><a href="{{ route('ledger.sales') }}" class="text-sm text-primary">{{ __('সব') }} →</a></div>
        <table class="tbl"><tbody>@foreach($recent as $i)<tr><td><a href="{{ route('invoices.show', $i) }}" class="font-semibold hover:underline">{{ $i->number }}</a><div class="text-xs muted">{{ bdate($i->invoice_date) }}</div></td><td class="text-sm">{{ $i->partyName() }}</td><td class="text-right font-semibold">{{ taka($i->total) }}@if($i->due > 0)<div class="text-xs text-due">{{ __('বাকি') }} {{ taka($i->due) }}</div>@endif</td></tr>@endforeach</tbody></table></div>
    @endif
    <div class="card"><div class="p-4 flex justify-between"><h3 class="font-bold">{{ __('কম স্টক') }}</h3><a href="{{ route('stock.index', ['tab' => 'low']) }}" class="text-sm text-primary">{{ __('সব') }} →</a></div>
        <table class="tbl"><tbody>@forelse($low as $p)<tr><td>{{ $p->name }}</td><td class="text-right"><span class="badge {{ $p->stock <= 0 ? 'badge-red' : 'badge-amber' }}">{{ qty($p->stock) }} {{ $p->unit }}</span></td></tr>@empty<tr><td class="muted text-center py-6">{{ __('সব পণ্যের স্টক ঠিক আছে') }} ✓</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
@if($chart)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const c = @js($chart);
    new Chart(document.getElementById('salesChart'), { type: 'bar',
        data: { labels: c.labels, datasets: [
            { label: @js(__('বিক্রি')), data: c.sales, backgroundColor: '#10b981', borderRadius: 6 },
            { label: @js(__('কেনা')), data: c.purchases, backgroundColor: '#3b82f6', borderRadius: 6 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: (x) => x.dataset.label + ': ' + taka(x.raw) } } },
            scales: { y: { ticks: { callback: (v) => bn(v) } }, x: { grid: { display: false } } } } });
});
</script>
@endpush
@endif
