@extends('layouts.app')
@section('title', $contact->name)
@section('content')
<x-page-header :title="$contact->name" :subtitle="__(\App\Models\Contact::TYPES[$contact->type]).($contact->phone ? ' · '.num($contact->phone) : '')" :back="route('contacts.index', ['type' => $contact->type])">
    @if($contact->phone)<a href="tel:{{ $contact->phone }}" class="btn btn-light"><x-icon name="phone" class="w-4 h-4"/></a>@endif
    @if(Route::has('duebook.statement'))<a target="_blank" href="{{ route('duebook.statement', $contact) }}" class="btn btn-light"><x-icon name="printer" class="w-4 h-4"/> {{ __('স্টেটমেন্ট') }}</a>@endif
    @if(can_do('contacts.edit'))<a href="{{ route('contacts.edit', $contact) }}" class="btn btn-light"><x-icon name="edit" class="w-4 h-4"/></a>@endif
    @if(can_do('contacts.delete'))<form method="post" action="{{ route('contacts.destroy', $contact) }}" data-confirm="{{ __('মুছবেন?') }}">@csrf @method('delete')<button class="btn btn-light text-rose-600"><x-icon name="trash" class="w-4 h-4"/></button></form>@endif
</x-page-header>
<div class="grid md:grid-cols-3 gap-3 mb-4">
    <div class="card card-pad md:col-span-1">
        <div class="muted text-sm">{{ $contact->balanceLabel() }}</div>
        <div class="text-3xl font-bold {{ $contact->balance > 0 ? 'text-income' : ($contact->balance < 0 ? 'text-due' : '') }}">{{ taka(abs($contact->balance)) }}</div>
        @if(Route::has('duebook.entry') && can_do('duebook.add'))
        <div class="grid grid-cols-2 gap-2 mt-3">
            <a href="{{ route('duebook.contact', [$contact, 'action' => 'received']) }}" class="btn btn-green">{{ __('পেয়েছি') }}</a>
            <a href="{{ route('duebook.contact', [$contact, 'action' => 'gave']) }}" class="btn btn-red">{{ __('দিয়েছি') }}</a>
        </div>
        @endif
        @if($contact->address)<div class="mt-3 text-sm muted">📍 {{ $contact->address }}</div>@endif
        @if($contact->type === 'employee')<div class="mt-2 text-sm">{{ $contact->designation }} · {{ __('বেতন') }} {{ taka($contact->salary) }}</div>@endif
    </div>
    <div class="card card-pad md:col-span-2 grid grid-cols-2 gap-3">
        @php($sale = $stats['sale'] ?? null) @php($pur = $stats['purchase'] ?? null)
        <div><div class="muted text-sm">{{ __('মোট বিক্রি') }}</div><div class="text-lg font-bold text-income">{{ taka($sale->t ?? 0) }}</div><div class="text-xs muted">{{ num($sale->c ?? 0) }} {{ __('টি ইনভয়েস') }}</div></div>
        <div><div class="muted text-sm">{{ __('মোট কেনা') }}</div><div class="text-lg font-bold text-purchase">{{ taka($pur->t ?? 0) }}</div><div class="text-xs muted">{{ num($pur->c ?? 0) }} {{ __('টি ইনভয়েস') }}</div></div>
        <div><div class="muted text-sm">{{ __('বিক্রিতে পেয়েছি') }}</div><div class="font-bold">{{ taka($sale->p ?? 0) }}</div></div>
        <div><div class="muted text-sm">{{ __('কেনায় দিয়েছি') }}</div><div class="font-bold">{{ taka($pur->p ?? 0) }}</div></div>
    </div>
</div>
@if($contact->type === 'employee' && Route::has('expenses.salary'))
<div class="card card-pad mb-4">
    <div class="flex justify-between items-center mb-2"><h3 class="font-bold">{{ __('বেতন পরিশোধ') }}</h3></div>
    <form method="post" action="{{ route('expenses.salary', $contact) }}" class="flex flex-wrap gap-2 mb-3">@csrf
        <input class="input w-36" name="amount" value="{{ (float) $contact->salary }}" inputmode="decimal" required>
        <input class="input w-40" type="month" name="month" value="{{ now()->format('Y-m') }}">
        <input class="input w-auto flex-1" name="note" placeholder="{{ __('নোট') }}">
        <button class="btn btn-dark">{{ __('বেতন দিন') }}</button>
    </form>
    @if($salaries->count())<table class="tbl"><tbody>@foreach($salaries as $s)<tr><td>{{ bdate($s->expense_date, false) }}</td><td>{{ $s->note }}</td><td class="text-right font-semibold text-due">{{ taka($s->amount) }}</td></tr>@endforeach</tbody></table>@endif
</div>
@endif
<div class="grid lg:grid-cols-2 gap-4">
<div class="card">
    <div class="p-4 flex justify-between items-center"><h3 class="font-bold">{{ __('বাকির হিসাব') }}</h3>
        <form class="flex gap-1 items-center"><x-date-range/><button class="btn btn-sm btn-light">✓</button></form></div>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('বিবরণ') }}</th><th class="text-right">{{ __('পাবো') }}</th><th class="text-right">{{ __('দেবো') }}</th><th class="text-right">{{ __('ব্যালান্স') }}</th></tr></thead><tbody>
    @forelse($entries as $e)
        <tr><td class="whitespace-nowrap text-sm">{{ bdate($e->entry_date) }}</td><td>{{ __(\App\Models\DueEntry::TYPES[$e->type] ?? $e->type) }}<div class="text-xs muted">{{ $e->note }}</div></td>
        <td class="text-right text-income">{{ $e->amount > 0 ? taka($e->amount) : '' }}</td><td class="text-right text-due">{{ $e->amount < 0 ? taka(abs($e->amount)) : '' }}</td>
        <td class="text-right font-semibold">{{ taka($e->balance_after) }}</td></tr>
    @empty <tr><td colspan="5"><x-empty/></td></tr> @endforelse
    </tbody></table></div>
    <div class="p-3">{{ $entries->links() }}</div>
</div>
<div class="card">
    <div class="p-4"><h3 class="font-bold">{{ __('সাম্প্রতিক ইনভয়েস') }}</h3></div>
    <table class="tbl"><tbody>
    @forelse($invoices as $inv)
        <tr><td><a class="font-semibold hover:underline" href="{{ Route::has('invoices.show') ? route('invoices.show', $inv) : '#' }}">{{ $inv->number }}</a><div class="text-xs muted">{{ bdate($inv->invoice_date) }}</div></td>
        <td><span class="badge {{ $inv->type === 'purchase' ? 'badge-blue' : 'badge-green' }}">{{ __($inv->typeLabel()) }}</span></td>
        <td class="text-right"><div class="font-semibold">{{ taka($inv->total) }}</div>@if($inv->due > 0)<div class="text-xs text-due">{{ __('বাকি') }} {{ taka($inv->due) }}</div>@endif</td></tr>
    @empty <tr><td><x-empty icon="receipt"/></td></tr> @endforelse
    </tbody></table>
</div>
</div>
@endsection
