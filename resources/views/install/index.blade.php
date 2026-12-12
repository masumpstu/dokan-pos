<!doctype html><html lang="bn" data-numerals="bn"><head>@include('partials.head')<title>ইনস্টলার — দোকান হিসাব</title></head>
<body class="min-h-screen"><div class="max-w-3xl mx-auto p-4 md:p-8 space-y-4">
<h1 class="text-3xl font-bold">দোকান হিসাব — ইনস্টলার</h1>
@include('partials.flash')
<div class="card card-pad"><h3 class="text-xl font-bold mb-2">১. সার্ভার রিকোয়ারমেন্ট</h3>
<table class="tbl">@foreach($checks as $k => $ok)<tr><td>{{ $k }}</td><td>{!! $ok ? '<span class="badge badge-green">✓ ঠিক আছে</span>' : '<span class="badge badge-red">✗ ঠিক করুন</span>' !!}</td></tr>@endforeach</table>
<p class="text-sm muted mt-2">✗ থাকলে cPanel → Select PHP Version থেকে extension চালু করুন, আর File Manager থেকে ফোল্ডারের Permission 755/775 দিন।</p></div>
<form method="post" action="{{ route('install.run') }}" class="card card-pad space-y-4">@csrf
<h3 class="text-xl font-bold">২. ডাটাবেস (cPanel → MySQL Databases)</h3>
<div class="grid md:grid-cols-2 gap-3">
<div><label class="label">সাইটের URL</label><input class="input" type="url" name="app_url" value="{{ old('app_url', $url) }}" required></div>
<div><label class="label">DB Host</label><input class="input" name="db_host" value="{{ old('db_host', 'localhost') }}" required></div>
<div><label class="label">DB Port</label><input class="input" type="number" name="db_port" value="{{ old('db_port', 3306) }}" required></div>
<div><label class="label">Database নাম</label><input class="input" name="db_database" value="{{ old('db_database') }}" required></div>
<div><label class="label">DB Username</label><input class="input" name="db_username" value="{{ old('db_username') }}" required></div>
<div><label class="label">DB Password</label><input class="input" type="password" name="db_password"></div>
</div>
<h3 class="text-xl font-bold">৩. সুপার অ্যাডমিন</h3>
<div class="grid md:grid-cols-2 gap-3">
<div><label class="label">নাম</label><input class="input" name="admin_name" value="{{ old('admin_name') }}" required></div>
<div><label class="label">মোবাইল</label><input class="input" name="admin_phone" value="{{ old('admin_phone') }}" required></div>
<div><label class="label">ইমেইল</label><input class="input" type="email" name="admin_email" value="{{ old('admin_email') }}" required></div><div></div>
<div><label class="label">পাসওয়ার্ড (৮+ অক্ষর)</label><input class="input" type="password" name="admin_password" required></div>
<div><label class="label">পাসওয়ার্ড আবার</label><input class="input" type="password" name="admin_password_confirmation" required></div>
</div>
<label class="flex gap-2 items-center"><input type="checkbox" name="demo" value="1"> ডেমো দোকান ও নমুনা ডাটা যোগ করুন (লগইন: 01700000000 / 123456)</label>
<button class="btn btn-dark w-full">এখনই ইনস্টল করুন</button>
</form></div></body></html>
