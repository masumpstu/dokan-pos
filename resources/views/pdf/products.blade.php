@extends('pdf.layout')
@section('title', __('পণ্য তালিকা'))
@section('content')
<table><thead><tr><th>#</th><th>{{ __('পণ্য') }}</th><th>{{ __('ক্যাটাগরি') }}</th><th>{{ __('বারকোড') }}</th><th class="r">{{ __('ক্রয়') }}</th><th class="r">{{ __('বিক্রয়') }}</th><th class="r">{{ __('পাইকারি') }}</th><th class="r">{{ __('স্টক') }}</th><th class="r">{{ __('স্টক মূল্য') }}</th></tr></thead><tbody>
@foreach($products as $i => $p)<tr><td>{{ num($i + 1) }}</td><td>{{ $p->name }}</td><td>{{ $p->category?->name }}</td><td>{{ $p->barcode }}</td><td class="r">{{ taka($p->purchase_price) }}</td><td class="r">{{ taka($p->sale_price) }}</td><td class="r">{{ $p->wholesale_price ? taka($p->wholesale_price) : '' }}</td><td class="r">{{ qty($p->stock) }} {{ $p->unit }}</td><td class="r">{{ taka($p->stockValue()) }}</td></tr>@endforeach
<tr class="tot"><td colspan="8" class="r">{{ __('মোট') }}</td><td class="r">{{ taka($products->sum(fn($p) => $p->stockValue())) }}</td></tr>
</tbody></table>
@endsection
