@props(['from' => request('from'), 'to' => request('to')])
<div class="flex items-center gap-1" x-data>
    <input type="date" name="from" value="{{ $from }}" class="input py-1.5 w-auto">
    <span class="muted">—</span>
    <input type="date" name="to" value="{{ $to }}" class="input py-1.5 w-auto">
</div>
