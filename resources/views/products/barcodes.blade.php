<!doctype html><html lang="bn"><head><meta charset="utf-8"><title>Barcode labels</title>
@include('partials.theme')
@vite(['resources/css/app.css'])
<style>body{background:#fff;color:#000}.labels{display:grid;grid-template-columns:repeat(auto-fill,minmax(50mm,1fr));gap:2mm;padding:4mm}
.lbl{border:1px dashed #bbb;padding:2mm;text-align:center;page-break-inside:avoid;height:30mm;overflow:hidden}.lbl svg{max-width:100%;height:14mm}
@media print{.no-print{display:none}.lbl{border-color:#eee}}</style></head><body>
<div class="no-print p-3 flex gap-2 items-center border-b"><button onclick="print()" class="btn btn-dark">🖨 {{ __('প্রিন্ট') }}</button>
<form class="flex gap-2 items-center">@foreach(request()->except('copies') as $k => $v)@if(!is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
<label>{{ __('প্রতিটির কপি') }}</label><input class="input w-20" type="number" name="copies" value="{{ request('copies', 1) }}" min="1" max="100"><button class="btn btn-light">{{ __('আপডেট') }}</button></form>
<span class="muted">{{ num(count($labels)) }} {{ __('টি লেবেল') }}</span></div>
<div class="labels">@foreach($labels as $l)<div class="lbl"><div style="font-size:10px;font-weight:600;white-space:nowrap;overflow:hidden">{{ shop()->name }}</div>
<div style="font-size:11px;white-space:nowrap;overflow:hidden">{{ $l['name'] }}</div>{!! $l['svg'] !!}<div style="font-size:10px">{{ $l['code'] }} · <b>{{ taka($l['price']) }}</b></div></div>@endforeach</div>
</body></html>
