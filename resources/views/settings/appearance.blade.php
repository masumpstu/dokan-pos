@extends(request()->routeIs('admin.*') ? 'layouts.app' : 'layouts.app')
@section('title', __('ফন্ট ও রং'))
@section('content')
<x-page-header :title="__('ফন্ট ও রং কাস্টমাইজ')" :subtitle="__('পরিবর্তন সাথে সাথে প্রিভিউতে দেখা যাবে; সেভ করলে সবার জন্য চালু হবে')">
    <form method="post" action="{{ $reset }}" data-confirm="{{ __('সব ডিজাইন ডিফল্টে ফেরাবেন?') }}">@csrf<button class="btn btn-light">{{ __('ডিফল্টে ফিরুন') }}</button></form>
</x-page-header>
<form method="post" enctype="multipart/form-data" action="{{ $action }}" class="grid lg:grid-cols-2 gap-4"
      x-data="{s: @js(collect($s)->only(\App\Support\Settings::appearanceKeys())), themes: @js($themes),
        apply(){ const r = document.documentElement.style; r.setProperty('--primary', this.s.color_primary); r.setProperty('--secondary', this.s.color_secondary); r.setProperty('--bg', this.s.color_bg); r.setProperty('--surface', this.s.color_surface); r.setProperty('--text', this.s.color_text);
                 r.setProperty('--font-heading', `'${this.s.font_heading}'`); r.setProperty('--font-body', `'${this.s.font_body}'`); r.setProperty('--fs-desktop', this.s.font_size_desktop+'px'); r.setProperty('--fs-mobile', this.s.font_size_mobile+'px'); r.setProperty('--lh', this.s.line_height); r.setProperty('--radius', this.s.radius+'px') },
        pick(k){ this.s.theme = k; Object.assign(this.s, {color_primary: this.themes[k].color_primary, color_secondary: this.themes[k].color_secondary, color_bg: this.themes[k].color_bg}); this.apply() }}"
      x-init="$watch('s', () => apply(), {deep: true})">@csrf
<div class="space-y-4">
    <div class="card card-pad"><h3 class="font-bold mb-2">{{ __('রেডি থিম') }}</h3>
        <input type="hidden" name="theme" :value="s.theme">
        <div class="grid grid-cols-3 gap-2">@foreach($themes as $k => $t)<button type="button" class="p-2 rounded-xl border text-sm" style="border-color:var(--line)" :class="s.theme==='{{ $k }}' && 'ring-2 ring-[var(--primary)]'" @click="pick('{{ $k }}')">
            <div class="flex gap-1 justify-center mb-1"><span class="w-5 h-5 rounded-full" style="background:{{ $t['color_primary'] }}"></span><span class="w-5 h-5 rounded-full" style="background:{{ $t['color_secondary'] }}"></span><span class="w-5 h-5 rounded-full border" style="background:{{ $t['color_bg'] }}"></span></div>{{ __($t['name']) }}</button>@endforeach</div>
        <p class="text-xs muted mt-2">{{ __('লোগো আপলোড করলে (সেটিংস পেইজ) লোগোর রং থেকে থিম অটো তৈরি হয়।') }}</p></div>
    <div class="card card-pad grid grid-cols-2 sm:grid-cols-3 gap-3"><h3 class="font-bold col-span-full">{{ __('নিজের রং') }}</h3>
        @foreach(['color_primary' => 'প্রধান রং', 'color_secondary' => 'দ্বিতীয় রং', 'color_bg' => 'ব্যাকগ্রাউন্ড', 'color_surface' => 'কার্ড', 'color_text' => 'লেখা'] as $k => $l)
            <label class="flex items-center gap-2"><input type="color" name="{{ $k }}" x-model="s.{{ $k }}" class="w-10 h-10 rounded border-0 bg-transparent"><span class="text-sm">{{ __($l) }}</span></label>@endforeach</div>
    <div class="card card-pad grid grid-cols-2 gap-3"><h3 class="font-bold col-span-full">{{ __('ফন্ট') }}</h3>
        @php($all = array_unique(array_filter(array_merge($fonts, [$s['custom_font_name']]))))
        <div><label class="label">{{ __('হেডিং ফন্ট') }}</label><select class="input" name="font_heading" x-model="s.font_heading">@foreach($all as $f)<option>{{ $f }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('লেখার ফন্ট') }}</label><select class="input" name="font_body" x-model="s.font_body">@foreach($all as $f)<option>{{ $f }}</option>@endforeach</select></div>
        <div><label class="label">{{ __('নিজের ফন্ট আপলোড (ttf/woff2)') }}</label><input type="file" name="custom_font_file" class="text-sm"></div>
        <div><label class="label">{{ __('ফন্টের নাম') }}</label><input class="input" name="custom_font_name" value="{{ $s['custom_font_name'] }}" placeholder="SolaimanLipi"></div>
        <div><label class="label">{{ __('লেখার সাইজ — ডেস্কটপ') }} (<span x-text="bn(s.font_size_desktop)"></span>px)</label><input type="range" min="13" max="22" name="font_size_desktop" x-model="s.font_size_desktop" class="w-full"></div>
        <div><label class="label">{{ __('লেখার সাইজ — মোবাইল') }} (<span x-text="bn(s.font_size_mobile)"></span>px)</label><input type="range" min="12" max="20" name="font_size_mobile" x-model="s.font_size_mobile" class="w-full"></div>
        <div><label class="label">{{ __('লাইনের উচ্চতা') }} (<span x-text="bn(s.line_height)"></span>)</label><input type="range" min="1.4" max="2.1" step="0.05" name="line_height" x-model="s.line_height" class="w-full"></div>
        <div><label class="label">{{ __('কোণ গোল') }} (<span x-text="bn(s.radius)"></span>px)</label><input type="range" min="0" max="24" name="radius" x-model="s.radius" class="w-full"></div></div>
    <div class="card card-pad grid grid-cols-2 gap-3"><h3 class="font-bold col-span-full">{{ __('অন্যান্য') }}</h3>
        <div><label class="label">{{ __('সংখ্যা') }}</label><select class="input" name="numerals" x-model="s.numerals"><option value="bn">বাংলা (১২৩)</option><option value="en">English (123)</option></select></div>
        <div class="space-y-1 pt-5"><label class="flex gap-2 items-center"><input type="checkbox" name="dark_mode_default" value="1" @checked($s['dark_mode_default'] === '1')> {{ __('ডিফল্ট ডার্ক মোড') }}</label>
            <label class="flex gap-2 items-center"><input type="checkbox" name="show_bangla_year" value="1" @checked($s['show_bangla_year'] === '1')> {{ __('তারিখে বঙ্গাব্দ দেখান') }}</label></div>
        <div><label class="label">Favicon</label><input type="file" name="favicon" accept="image/*" class="text-sm"></div>
        <div><label class="label">{{ __('হেডার ছবি') }}</label><input type="file" name="header_image" accept="image/*" class="text-sm"></div></div>
    <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
</div>
<div class="lg:sticky lg:top-20 h-fit"><div class="label">{{ __('লাইভ প্রিভিউ') }}</div>
    <div class="card card-pad space-y-3" style="background:var(--bg)">
        <h2 class="text-2xl font-bold font-heading">{{ __('আজকের বিক্রি') }}</h2>
        <p>{{ __('বাংলা লেখা দেখতে কেমন লাগছে — যুক্তাক্ষর: ক্ষ, ঙ্গ, ন্ত্র, স্ক্র।') }} <span x-text="s.numerals==='bn' ? '৳১২,৩৪,৫৬৭.০০' : '৳12,34,567.00'"></span></p>
        <div class="grid grid-cols-2 gap-2"><div class="card p-3"><div class="muted text-sm">{{ __('বিক্রি') }}</div><div class="text-xl font-bold text-income">৳৮,৫০০</div></div><div class="card p-3"><div class="muted text-sm">{{ __('বাকি') }}</div><div class="text-xl font-bold text-due">৳২,২০০</div></div></div>
        <div class="flex gap-2 flex-wrap"><span class="btn btn-primary">{{ __('প্রধান বোতাম') }}</span><span class="btn" style="background:var(--secondary);color:#fff">{{ __('দ্বিতীয়') }}</span><span class="btn btn-dark">{{ __('বিক্রি') }}</span></div>
        <div class="pill-tabs"><span class="active">{{ __('আজ') }}</span><span>{{ __('সপ্তাহ') }}</span><span>{{ __('মাস') }}</span></div>
        <div class="space-y-2"><div class="skeleton h-4 w-3/4"></div><div class="skeleton h-4 w-1/2"></div></div>
    </div></div>
</form>
@endsection
