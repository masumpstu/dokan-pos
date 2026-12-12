<!doctype html><html lang="bn" data-numerals="bn"><head>@include('partials.head')<title>ইনস্টল সম্পন্ন</title></head>
<body class="min-h-screen"><div class="max-w-2xl mx-auto p-4 md:p-8"><div class="card card-pad space-y-3">
<h1 class="text-2xl font-bold text-income">✓ ইনস্টল সম্পন্ন হয়েছে</h1>
<p>এখন cPanel → <b>Cron Jobs</b> এ প্রতি মিনিটের জন্য এই কমান্ড দিন:</p>
<pre class="p-3 rounded-lg bg-gray-900 text-gray-100 text-sm overflow-x-auto">/usr/local/bin/php {{ base_path('artisan') }} schedule:run >> /dev/null 2>&1</pre>
@if($demo)<p>ডেমো দোকান লগইন: <b>01700000000</b> / <b>123456</b></p>@endif
<a href="{{ $url }}/login" class="btn btn-dark">লগইন পেইজে যান</a>
</div></div></body></html>
