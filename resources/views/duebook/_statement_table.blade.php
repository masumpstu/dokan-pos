<table class="tbl" style="width:100%"><thead><tr><th>{{ __('তারিখ') }}</th><th>{{ __('বিবরণ') }}</th><th class="text-right r">{{ __('পাবো (+)') }}</th><th class="text-right r">{{ __('দেবো/জমা (−)') }}</th><th class="text-right r">{{ __('ব্যালান্স') }}</th></tr></thead><tbody>
@if($from)<tr><td></td><td>{{ __('আগের ব্যালান্স') }}</td><td></td><td></td><td class="text-right r">{{ taka($opening) }}</td></tr>@endif
@php($bal = $opening)
@foreach($entries as $e) @php($bal += (float) $e->amount)
<tr><td>{{ bdate($e->entry_date, false) }}</td><td>{{ __(\App\Models\DueEntry::TYPES[$e->type] ?? $e->type) }} {{ $e->note ? '— '.$e->note : '' }}</td>
<td class="text-right r">{{ $e->amount > 0 ? taka($e->amount) : '' }}</td><td class="text-right r">{{ $e->amount < 0 ? taka(abs($e->amount)) : '' }}</td><td class="text-right r">{{ taka($bal) }}</td></tr>
@endforeach
<tr style="font-weight:bold"><td colspan="4" class="text-right r">{{ $bal >= 0 ? __('মোট পাওনা') : __('মোট দেনা') }}</td><td class="text-right r">{{ taka(abs($bal)) }}</td></tr>
</tbody></table>
