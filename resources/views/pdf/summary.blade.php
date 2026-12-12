@extends('pdf.layout')
@section('title', __('ব্যবসার সারসংক্ষেপ'))
@section('subtitle'){{ bdate($from, false) }} — {{ bdate($to, false) }} · @endsection
@section('content')
<table><tbody>
@foreach(app(\App\Http\Controllers\Shop\ReportController::class)->summaryRows($s) as [$l, $v])<tr><td>{{ $l }}</td><td class="r">{{ taka($v) }}</td></tr>@endforeach
</tbody></table>
<p class="muted">{{ __('সামগ্রিক ব্যালান্স') }} = {{ __('নগদ বিক্রি') }} + {{ __('বাকি আদায়') }} + {{ __('অন্যান্য আয়') }} − {{ __('নগদ কেনা') }} − {{ __('সাপ্লায়ারকে বাকি পরিশোধ') }} − {{ __('খরচ') }} − {{ __('ফেরত') }}</p>
@endsection
