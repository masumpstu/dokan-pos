<!doctype html>
<html lang="{{ app()->getLocale() }}" data-numerals="{{ numeral_mode() }}">
<head>
    @include('partials.head')
    <title>@yield('title') — {{ \App\Support\Settings::platform('site_name') }}</title>
</head>
<body class="min-h-screen antialiased">
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between p-10 text-white" style="background:linear-gradient(140deg,var(--primary),#0b1220)">
        <div class="text-2xl font-heading font-bold">৳ {{ \App\Support\Settings::platform('site_name') }}</div>
        <div>
            <h1 class="text-4xl font-heading font-bold mb-4">{{ __('দোকানের সব হিসাব, এক জায়গায়') }}</h1>
            <ul class="space-y-2 text-white/85 text-lg">
                <li>✓ {{ __('বিক্রি, কেনা, স্টক ও বাকির খাতা') }}</li>
                <li>✓ {{ __('বারকোড স্ক্যান ও থার্মাল প্রিন্ট') }}</li>
                <li>✓ {{ __('ক্যাশবক্স, লাভ-ক্ষতি ও রিপোর্ট') }}</li>
                <li>✓ {{ __('এসএমএস তাগাদা ও অনলাইন শপ') }}</li>
            </ul>
        </div>
        <div class="text-white/60 text-sm">{{ __('সাপোর্ট') }}: {{ num(\App\Support\Settings::platform('support_phone')) }}</div>
    </div>
    <div class="flex items-center justify-center p-4 md:p-10">
        <div class="w-full max-w-md">
            <div class="flex justify-between items-center mb-6">
                <div class="lg:hidden text-xl font-heading font-bold" style="color:var(--primary)">৳ {{ \App\Support\Settings::platform('site_name') }}</div>
                <button class="ml-auto text-sm px-2 py-1 rounded border" style="border-color:var(--line)" onclick="setLang('{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}')">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</button>
            </div>
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
