@extends('layouts.app')
@section('title', __('ব্যবসার রিপোর্ট'))
@section('content')
<x-page-header :title="__('ব্যবসার রিপোর্ট')" :subtitle="bdate($from, false).' — '.bdate($to, false)">
    <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank" class="btn btn-light">PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-light">Excel</a>
    <button onclick="print()" class="btn btn-light"><x-icon name="printer" class="w-4 h-4"/></button>
</x-page-header>
<x-period-filter/>
<div class="grid lg:grid-cols-3 gap-4 mb-6">
    <div class="card card-pad lg:col-span-2">
        <h3 class="font-bold mb-3">{{ __('সারসংক্ষেপ') }}</h3>
        <div class="grid sm:grid-cols-2 gap-x-6">
            @foreach([['মোট বিক্রি', $s['sales'], 'text-income'], ['নগদ বিক্রি', $s['cash_sales'], ''], ['বাকি আদায়', $s['due_collected'], 'text-income'], ['অন্যান্য আয়', $s['other_income'], 'text-income'],
                      ['নগদ কেনা', $s['cash_purchases'], 'text-purchase'], ['সাপ্লায়ারকে বাকি পরিশোধ', $s['supplier_due_paid'], 'text-due'], ['খরচ (বেতনসহ)', $s['other_expenses'], 'text-due'], ['ফেরত বাবদ (নিট)', $s['refunds'], 'text-due']] as [$l, $v, $c])
                <div class="flex justify-between py-2 border-b" style="border-color:var(--line)"><span>{{ __($l) }}</span><span class="font-semibold {{ $c }}">{{ taka($v) }}</span></div>
            @endforeach
        </div>
        <div class="mt-4 p-3 rounded-xl" style="background:color-mix(in srgb,var(--primary) 8%,transparent)">
            <div class="flex justify-between text-lg font-bold"><span>{{ __('সামগ্রিক ব্যালান্স') }}</span><span class="{{ $s['balance'] >= 0 ? 'text-income' : 'text-due' }}">{{ taka($s['balance']) }}</span></div>
            <div class="text-xs muted mt-1">= {{ __('নগদ বিক্রি') }} + {{ __('বাকি আদায়') }} + {{ __('অন্যান্য আয়') }} − {{ __('নগদ কেনা') }} − {{ __('সাপ্লায়ারকে বাকি পরিশোধ') }} − {{ __('খরচ') }} − {{ __('ফেরত') }}</div>
            <div class="text-xs muted">= {{ taka($s['cash_sales']) }} + {{ taka($s['due_collected']) }} + {{ taka($s['other_income']) }} − {{ taka($s['cash_purchases']) }} − {{ taka($s['supplier_due_paid']) }} − {{ taka($s['other_expenses']) }} − {{ taka($s['refunds']) }}</div>
        </div>
    </div>
    <div class="space-y-3">
        <div class="card card-pad"><div class="muted text-sm">{{ __('মোট লাভ (বিক্রি − পণ্যের দাম)') }}</div><div class="text-2xl font-bold {{ $s['gross_profit'] >= 0 ? 'text-income' : 'text-due' }}">{{ taka($s['gross_profit']) }}</div>
            <div class="text-xs muted">{{ taka($s['net_sales'] - ($s['net_sales'] - $s['cost'] - $s['gross_profit'])) }} − {{ taka($s['cost']) }}</div></div>
        <div class="card card-pad"><div class="muted text-sm">{{ __('নিট লাভ (আয় ও খরচ সহ)') }}</div><div class="text-2xl font-bold {{ $s['net_profit'] >= 0 ? 'text-income' : 'text-due' }}">{{ taka($s['net_profit']) }}</div></div>
        <div class="grid grid-cols-2 gap-2 no-print">
            @if(can_do('incomes.add'))<button class="btn btn-green" @click="$dispatch('quick-entry', 'incomes')">+ {{ __('আয়') }}</button>@endif
            @if(can_do('expenses.add'))<button class="btn btn-red" @click="$dispatch('quick-entry', 'expenses')">+ {{ __('খরচ') }}</button>@endif
        </div>
    </div>
</div>
<h2 class="font-bold text-lg mb-3">{{ __('বিস্তারিত রিপোর্ট') }}</h2>
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    @foreach(\App\Http\Controllers\Shop\ReportController::REPORTS as $k => [$l, $icon, $bg])
        <a href="{{ route('reports.show', array_merge(['type' => $k], request()->only('period', 'from', 'to'))) }}" class="stat text-center"><span class="ico {{ $bg }} w-11 h-11 mx-auto mb-1"><x-icon :name="$icon"/></span><div class="font-semibold text-sm">{{ __($l) }}</div></a>
    @endforeach
</div>
<div x-data="{k:null}" @quick-entry.window="k=$event.detail" x-show="k" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" @click.self="k=null">
    <form method="post" :action="k==='incomes' ? '{{ Route::has('incomes.store') ? route('incomes.store') : '' }}' : '{{ Route::has('expenses.store') ? route('expenses.store') : '' }}'" class="card card-pad w-full max-w-sm space-y-3">@csrf
        <h3 class="font-bold text-lg" x-text="k==='incomes' ? '{{ __('নতুন আয়') }}' : '{{ __('নতুন খরচ') }}'"></h3>
        <input class="input text-xl" name="amount" inputmode="decimal" required placeholder="{{ __('টাকা') }}">
        <input class="input" name="new_category" placeholder="{{ __('খাত (যেমন: ভাড়া)') }}">
        <input class="input" type="date" name="expense_date" value="{{ now()->toDateString() }}" required>
        <input class="input" name="note" placeholder="{{ __('নোট') }}">
        <button class="btn btn-dark w-full">{{ __('সেভ') }}</button>
    </form>
</div>
@endsection
