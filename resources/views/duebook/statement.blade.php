<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>{{ __('স্টেটমেন্ট') }} — {{ $contact->name }}</title>@include('partials.theme')@vite(['resources/css/app.css'])
<style>body{background:#fff;color:#000}@media print{.no-print{display:none}}</style></head><body>
<div class="max-w-3xl mx-auto p-6">
<form class="no-print flex flex-wrap gap-2 mb-4 items-center"><x-date-range/><button class="btn btn-light">{{ __('দেখুন') }}</button><button type="button" onclick="print()" class="btn btn-dark">🖨 {{ __('প্রিন্ট') }}</button><a class="btn btn-light" href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}">PDF</a></form>
<div class="flex justify-between border-b-2 border-black pb-2 mb-3"><div><div class="text-2xl font-bold">{{ shop()->name }}</div><div>{{ shop()->address }} {{ num(shop()->phone) }}</div></div>
<div class="text-right"><div class="font-bold">{{ __('হিসাব বিবরণী') }}</div><div>{{ $from ? bdate($from, false) : '' }} — {{ bdate($to ?? now(), false) }}</div></div></div>
<div class="mb-3"><b>{{ $contact->name }}</b> · {{ num($contact->phone) }} · {{ $contact->address }}</div>
@include('duebook._statement_table')
</div></body></html>
