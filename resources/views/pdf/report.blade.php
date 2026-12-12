@extends('pdf.layout')
@section('title', $title)
@section('subtitle'){{ in_array($type, ['stock', 'due']) ? '' : bdate($from, false).' — '.bdate($to, false).' · ' }}@endsection
@section('content')
<table><thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@foreach($rows as $r)<tr>@foreach($r as $i => $v)<td class="{{ is_numeric($v) ? 'r' : '' }}">{{ in_array($i, $money) && is_numeric($v) ? taka($v) : (is_numeric($v) ? qty($v) : $v) }}</td>@endforeach</tr>@endforeach
@if($totals)<tr class="tot">@foreach($totals as $i => $v)<td class="{{ is_numeric($v) ? 'r' : '' }}">{{ is_numeric($v) ? taka($v) : $v }}</td>@endforeach</tr>@endif
</tbody></table>
@endsection
