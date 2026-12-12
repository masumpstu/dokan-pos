<html><head><meta charset="utf-8"><style>
body{font-family:hindsiliguri;font-size:10.5pt;color:#111}h1{font-size:16pt;margin:0}h2{font-size:13pt;margin:8px 0 4px}
table{width:100%;border-collapse:collapse}th{background:#f1f1f1;text-align:left;font-weight:bold}th,td{border:1px solid #ccc;padding:4px 6px}
.r{text-align:right}.muted{color:#666}.head{border-bottom:2px solid #111;padding-bottom:6px;margin-bottom:8px}.tot td{font-weight:bold;background:#fafafa}
</style></head><body>
<div class="head"><table style="border:none"><tr><td style="border:none"><h1>{{ shop()?->name }}</h1><div class="muted">{{ shop()?->address }} {{ shop()?->phone ? '· '.num(shop()->phone) : '' }}</div></td>
<td style="border:none" class="r"><b>@yield('title')</b><br><span class="muted">@yield('subtitle'){{ bdate(now()) }}</span></td></tr></table></div>
@yield('content')
</body></html>
