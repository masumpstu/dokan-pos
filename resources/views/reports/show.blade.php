@extends('layouts.app')
@section('title', $title)
@section('content')
<x-page-header :title="$title" :subtitle="in_array($type, ['stock', 'due']) ? __('বর্তমান অবস্থা') : bdate($from, false).' — '.bdate($to, false)" :back="route('reports.index', request()->only('period', 'from', 'to'))">
    <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" target="_blank" class="btn btn-light">PDF</a>
    <a href="{{ request()->fullUrlWithQuery(['export' => 1]) }}" class="btn btn-light">Excel</a>
    <button onclick="print()" class="btn btn-light"><x-icon name="printer" class="w-4 h-4"/></button>
</x-page-header>
@unless(in_array($type, ['stock', 'due']))<x-period-filter/>@endunless
<div class="card overflow-x-auto"><table class="tbl"><thead><tr>@foreach($headings as $i => $h)<th class="{{ in_array($i, $money) || (isset($rows[0][$i]) && is_numeric($rows[0][$i])) ? 'text-right' : '' }}">{{ $h }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $r)<tr>@foreach($r as $i => $v)<td class="{{ is_numeric($v) ? 'text-right' : '' }} {{ in_array($i, $money) && is_numeric($v) && $v < 0 ? 'text-due' : '' }}">{{ in_array($i, $money) && is_numeric($v) ? taka($v) : (is_numeric($v) ? qty($v) : $v) }}</td>@endforeach</tr>
@empty<tr><td colspan="{{ count($headings) }}"><x-empty/></td></tr>@endforelse
@if($totals)<tr class="font-bold" style="background:color-mix(in srgb,var(--text) 5%,transparent)">@foreach($totals as $i => $v)<td class="{{ is_numeric($v) ? 'text-right' : '' }}">{{ is_numeric($v) ? (in_array($i, $money) || $type === 'profit_loss' ? taka($v) : qty($v)) : $v }}</td>@endforeach</tr>@endif
</tbody></table></div>
@endsection
