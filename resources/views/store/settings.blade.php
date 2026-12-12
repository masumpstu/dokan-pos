@extends('layouts.app')
@section('title', __('শপ সেটিংস'))
@section('content')
<x-page-header :title="__('অনলাইন শপ সেটিংস ও কাস্টমাইজ')"/>
@include('store._nav')
<form method="post" enctype="multipart/form-data" action="{{ route('store.settings.save') }}" class="grid lg:grid-cols-2 gap-4">@csrf
<div class="space-y-4">
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('সাধারণ') }}</h3>
        <label class="flex gap-2 items-center"><input type="checkbox" name="store_enabled" value="1" @checked($s['store_enabled'] === '1')> {{ __('অনলাইন শপ চালু') }}</label>
        <div><label class="label">{{ __('শপের লিংক নাম') }}</label><div class="flex items-center gap-1"><span class="muted text-sm">{{ env('STORE_ROOT_DOMAIN') ? '' : url('/s').'/' }}</span><input class="input" name="slug" value="{{ shop()->slug }}"><span class="muted text-sm">{{ env('STORE_ROOT_DOMAIN') ? '.'.env('STORE_ROOT_DOMAIN') : '' }}</span></div></div>
        <div><label class="label">{{ __('নিজস্ব ডোমেইন (ঐচ্ছিক)') }}</label><input class="input" name="custom_domain" value="{{ shop()->custom_domain }}" placeholder="myshop.com">
            <p class="text-xs muted mt-1">{{ __('ডোমেইনের DNS-এ A রেকর্ড এই সার্ভারের IP-তে দিন এবং cPanel-এ Addon/Alias ডোমেইন হিসেবে যোগ করুন।') }}</p></div>
        <div><label class="label">{{ __('শপের শিরোনাম') }}</label><input class="input" name="store_title" value="{{ $s['store_title'] }}" placeholder="{{ shop()->name }}"></div>
        <div><label class="label">{{ __('ট্যাগলাইন') }}</label><input class="input" name="store_tagline" value="{{ $s['store_tagline'] }}"></div>
        <div><label class="label">{{ __('ব্যানার ছবি') }}</label>@if($s['store_banner'])<img src="{{ upload_url($s['store_banner']) }}" class="h-24 rounded-lg mb-2 object-cover">@endif<input type="file" name="store_banner" accept="image/*" class="text-sm"></div>
        <div><label class="label">{{ __('থিম') }}</label><div class="grid grid-cols-3 gap-2">@foreach(['classic' => 'ক্লাসিক', 'modern' => 'মডার্ন', 'minimal' => 'মিনিমাল'] as $k => $l)<label class="p-3 border rounded-xl text-center cursor-pointer has-[:checked]:ring-2 has-[:checked]:ring-[var(--primary)]" style="border-color:var(--line)"><input type="radio" class="hidden" name="store_theme" value="{{ $k }}" @checked($s['store_theme'] === $k)>{{ __($l) }}</label>@endforeach</div>
            <p class="text-xs muted mt-1">{{ __('রং ও ফন্ট "ফন্ট ও রং" পেইজ থেকে বদলান — শপেও একই থিম দেখাবে।') }}</p></div>
    </div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('ডেলিভারি ও পেমেন্ট') }}</h3>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('শহরের ভেতরে চার্জ') }}</label><input class="input" name="store_delivery_charge_inside" value="{{ $s['store_delivery_charge_inside'] }}"></div>
        <div><label class="label">{{ __('শহরের বাইরে চার্জ') }}</label><input class="input" name="store_delivery_charge_outside" value="{{ $s['store_delivery_charge_outside'] }}"></div></div>
        <label class="flex gap-2 items-center"><input type="checkbox" name="store_cod" value="1" @checked($s['store_cod'] === '1')> {{ __('ক্যাশ অন ডেলিভারি') }}</label>
        <label class="flex gap-2 items-center"><input type="checkbox" name="store_online_payment" value="1" @checked($s['store_online_payment'] === '1')> {{ __('অনলাইন পেমেন্ট (পেমেন্ট গেটওয়ে)') }}</label>
    </div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('দোকানের নিজস্ব পেমেন্ট গেটওয়ে (ঐচ্ছিক)') }}</h3>
        <p class="text-xs muted">{{ __('দিলে অনলাইন অর্ডারের টাকা সরাসরি আপনার অ্যাকাউন্টে যাবে; না দিলে প্ল্যাটফর্মের গেটওয়ে ব্যবহার হবে।') }}</p>
        @include('admin._gateway_form', ['drivers' => ['none' => 'প্ল্যাটফর্মের গেটওয়ে', 'paygate' => 'আমার PayGate', 'custom' => 'কাস্টম API'], 'driverName' => 'shop_gateway_driver',
            'g' => ['driver' => $gw['driver'] ?? 'none'] + $gw, 'prefix' => ['url' => 'shop_gateway_url', 'secret' => 'shop_gateway_secret', 'webhook_secret' => 'shop_gateway_webhook_secret', 'custom' => 'shop_gateway_custom']])
    </div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('ডেলিভারি পার্টনার') }}</h3>
        @foreach(['steadfast' => ['api_key', 'secret_key'], 'redx' => ['token'], 'pathao' => ['client_id', 'client_secret', 'username', 'password', 'store_id', 'sandbox']] as $p => $fields)
            <details class="border rounded-xl p-3" style="border-color:var(--line)" @if(!empty(array_filter((array) ($courier[$p] ?? [])))) open @endif><summary class="font-semibold cursor-pointer">{{ \App\Services\CourierService::PARTNERS[$p] }}</summary>
            <div class="grid grid-cols-2 gap-2 mt-2">@foreach($fields as $f)<div><label class="label">{{ $f }}</label><input class="input" name="courier[{{ $p }}][{{ $f }}]" value="{{ $courier[$p][$f] ?? '' }}" {{ str_contains($f, 'secret') || $f === 'password' ? 'type=password' : '' }}></div>@endforeach</div></details>
        @endforeach
    </div>
</div>
<div class="space-y-4">
    <div class="card card-pad space-y-3"><h3 class="font-bold">SEO</h3>
        <div><label class="label">Meta title</label><input class="input" name="store_meta_title" value="{{ $s['store_meta_title'] }}"></div>
        <div><label class="label">Meta description</label><textarea class="input" rows="2" name="store_meta_description">{{ $s['store_meta_description'] }}</textarea></div></div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('যোগাযোগ ও সোশ্যাল') }}</h3>
        <div><label class="label">Facebook {{ __('পেইজ লিংক') }}</label><input class="input" name="store_facebook" value="{{ $s['store_facebook'] }}"></div>
        <div><label class="label">WhatsApp {{ __('নম্বর') }}</label><input class="input" name="store_whatsapp" value="{{ $s['store_whatsapp'] }}"></div>
        <div><label class="label">Google Map embed {{ __('লিংক/কোড') }}</label><textarea class="input" rows="2" name="store_map_embed">{{ $s['store_map_embed'] }}</textarea></div>
        <p class="text-xs muted">{{ __('ঠিকানা ও ফোন দোকানের প্রোফাইল (সেটিংস) থেকে নেওয়া হয়।') }}</p></div>
    <div class="card card-pad space-y-3"><h3 class="font-bold">{{ __('শপ পলিসি পেইজ') }}</h3>
        @foreach(\App\Models\StorePage::DEFAULTS as $slug => $title)<div><label class="label">{{ __($title) }}</label><textarea class="input" rows="3" name="pages[{{ $slug }}]">{{ $pages[$slug]->body ?? '' }}</textarea></div>@endforeach</div>
    <button class="btn btn-dark w-full">{{ __('সেভ করুন') }}</button>
</div>
</form>
@endsection
