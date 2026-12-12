<div class="pill-tabs mb-4">
@foreach(['store.manage' => 'ওভারভিউ', 'store.orders' => 'অর্ডার', 'store.products' => 'অনলাইন পণ্য', 'store.promos' => 'প্রোমো কোড', 'store.fraud' => 'ফ্রড চেক', 'store.settings' => 'সেটিংস ও কাস্টমাইজ'] as $r => $l)
    <a href="{{ route($r) }}" class="{{ request()->routeIs($r) || ($r === 'store.orders' && request()->routeIs('store.orders.*')) ? 'active' : '' }}">{{ __($l) }}</a>
@endforeach
</div>
