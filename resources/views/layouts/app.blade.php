<!doctype html>
<html lang="{{ app()->getLocale() }}" data-numerals="{{ numeral_mode() }}" data-currency="{{ setting('currency', '৳') }}" data-dark-default="{{ setting('dark_mode_default') }}">
<head>
    @include('partials.head')
    <title>@yield('title', __('ড্যাশবোর্ড')) — {{ shop()?->name ?? setting('site_name') }}</title>
    @stack('head')
</head>
<body class="min-h-screen antialiased" x-data>
@php($admin = request()->routeIs('admin.*'))
{{-- Top bar --}}
<header class="fixed top-0 inset-x-0 z-40 h-14 flex items-center gap-2 px-3 md:px-4 border-b no-print" style="background:var(--surface);border-color:var(--line)">
    <button class="p-2 rounded-lg hover:bg-black/5" @click="$store.ui.toggleSidebar()" aria-label="Menu"><x-icon name="menu"/></button>
    <a href="{{ $admin ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2 min-w-0">
        @if(shop()?->logo && !$admin)
            <img src="{{ upload_url(shop()->logo) }}" class="h-8 w-8 rounded-lg object-cover" alt="">
        @else
            <span class="h-8 w-8 rounded-lg grid place-items-center text-white font-bold" style="background:var(--primary)">৳</span>
        @endif
        <span class="font-heading font-bold truncate hidden sm:block">{{ $admin ? __('সুপার অ্যাডমিন') : (shop()?->name ?? setting('site_name')) }}</span>
    </a>
    <div class="ml-auto flex items-center gap-1">
        <div class="hidden md:flex items-center text-sm rounded-lg border mr-1" style="border-color:var(--line)">
            <button class="px-2 py-1" @click="$store.ui.font(-0.05)" title="ছোট">অ-</button>
            <button class="px-2 py-1 border-x" style="border-color:var(--line)" @click="$store.ui.font(0)">অ</button>
            <button class="px-2 py-1" @click="$store.ui.font(0.05)" title="বড়">অ+</button>
        </div>
        <button class="hidden md:inline-flex px-2 py-1 text-sm rounded-lg border" style="border-color:var(--line)" onclick="toggleNumerals('{{ numeral_mode() }}')" title="{{ __('বাংলা/ইংরেজি সংখ্যা') }}">{{ numeral_mode() === 'bn' ? '১২৩' : '123' }}</button>
        <button class="hidden md:inline-flex px-2 py-1 text-sm rounded-lg border" style="border-color:var(--line)" onclick="setLang('{{ app()->getLocale() === 'bn' ? 'en' : 'bn' }}')">{{ app()->getLocale() === 'bn' ? 'EN' : 'বাং' }}</button>
        <button class="p-2 rounded-lg hover:bg-black/5" @click="$store.ui.toggleDark()" title="{{ __('ডার্ক মোড') }}"><x-icon name="moon"/></button>
        <button class="hidden lg:inline-flex p-2 rounded-lg hover:bg-black/5" :class="$store.ui.mobile && 'text-primary'" @click="$store.ui.toggleMobile()" title="{{ __('মোবাইল ভিউ') }}"><x-icon name="mobile-view"/></button>
        <a class="p-2 rounded-lg hover:bg-black/5 text-emerald-600" target="_blank" href="https://wa.me/{{ preg_replace('/\D/', '', \App\Support\Settings::platform('support_whatsapp')) }}" title="WhatsApp {{ __('সাপোর্ট') }}"><x-icon name="whatsapp"/></a>
        @if(!$admin && shop() && Route::has('notifications.index'))
            @php($unread = \App\Models\ShopNotification::whereNull('read_at')->count())
            <a href="{{ route('notifications.index') }}" class="relative p-2 rounded-lg hover:bg-black/5" title="{{ __('নোটিফিকেশন') }}"><x-icon name="bell"/>
                @if($unread)<span class="absolute top-1 right-1 min-w-4 h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] leading-4 text-center">{{ num($unread > 99 ? '99+' : $unread) }}</span>@endif
            </a>
        @endif
        @if(!$admin && Route::has('settings.index') && can_do('settings.view'))
            <a href="{{ route('settings.index') }}" class="p-2 rounded-lg hover:bg-black/5 hidden sm:inline-flex" title="{{ __('সেটিংস') }}"><x-icon name="cog"/></a>
        @endif
        <div class="relative" x-data="{o:false}" @click.outside="o=false">
            <button @click="o=!o" class="flex items-center gap-2 pl-1 pr-2 py-1 rounded-full hover:bg-black/5">
                <span class="h-8 w-8 rounded-full grid place-items-center text-white text-sm font-bold" style="background:var(--secondary)">{{ mb_substr(shop()?->name ?? auth()->user()->name, 0, 1) }}</span>
                <span class="hidden md:block text-sm text-left leading-tight max-w-36 truncate">{{ auth()->user()->name }}<br><span class="muted text-xs">{{ __(auth()->user()->roleName()) }}</span></span>
            </button>
            <div x-show="o" x-cloak x-transition class="absolute right-0 mt-2 w-64 card p-2 z-50">
                <div class="px-3 py-2 text-sm"><b>{{ auth()->user()->name }}</b><div class="muted">{{ num(auth()->user()->phone) }}</div></div>
                @if(auth()->user()->shops->count() > 1 || auth()->user()->is_super_admin)
                    <div class="border-t my-1" style="border-color:var(--line)"></div>
                    <div class="px-3 text-xs muted">{{ __('দোকান বদলান') }}</div>
                    @foreach(auth()->user()->shops as $s)
                        <form method="post" action="{{ route('shop.switch', $s) }}">@csrf<button class="nav-item w-full {{ shop()?->id === $s->id ? 'active' : '' }}">{{ $s->name }}</button></form>
                    @endforeach
                @endif
                <div class="border-t my-1" style="border-color:var(--line)"></div>
                @if(auth()->user()->is_super_admin)<a class="nav-item" href="{{ $admin ? route('dashboard') : route('admin.dashboard') }}">{{ $admin ? __('দোকানে যান') : __('সুপার অ্যাডমিন প্যানেল') }}</a>@endif
                @if(Route::has('profile.edit'))<a class="nav-item" href="{{ route('profile.edit') }}">{{ __('প্রোফাইল ও পাসওয়ার্ড') }}</a>@endif
                @if(Route::has('shop.create'))<a class="nav-item" href="{{ route('shop.create') }}">+ {{ __('নতুন দোকান') }}</a>@endif
                <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-item w-full text-rose-600"><x-icon name="logout"/> {{ __('লগআউট') }}</button></form>
            </div>
        </div>
    </div>
</header>

{{-- Sidebar --}}
<div x-show="$store.ui.sidebar" x-cloak class="fixed inset-0 bg-black/30 z-30 lg:hidden no-print" @click="$store.ui.toggleSidebar()"></div>
<aside id="sidebar" class="fixed z-30 top-14 bottom-0 left-0 w-64 overflow-y-auto border-r p-3 transition-transform no-print"
       style="background:var(--surface);border-color:var(--line)" :class="$store.ui.sidebar ? 'translate-x-0' : '-translate-x-full'">
    @if($admin)
        <nav class="space-y-0.5">
            @foreach(\App\Support\Menu::adminItems() as [$r, $label, $icon, $color, $pattern])
                <a href="{{ route($r) }}" class="nav-item {{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}"><span class="ico {{ $color }}"><x-icon :name="$icon" class="w-4 h-4"/></span>{{ __($label) }}</a>
            @endforeach
        </nav>
    @else
        @foreach(\App\Support\Menu::groups() as [$glabel, $items])
            <div class="mb-3">
                <div class="px-3 mb-1 text-xs font-bold uppercase tracking-wide muted">{{ __($glabel) }}</div>
                <nav class="space-y-0.5">
                    @foreach($items as [$r, $label, $icon, $color, $perm, $pattern])
                        <a href="{{ route($r) }}" class="nav-item {{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}"><span class="ico {{ $color }}"><x-icon :name="$icon" class="w-4 h-4"/></span>{{ __($label) }}</a>
                    @endforeach
                </nav>
            </div>
        @endforeach
    @endif
</aside>

<div id="main-wrap" class="pt-14 transition-all" :class="$store.ui.sidebar && !$store.ui.mobile ? 'lg:ml-64' : ''">
    <main class="p-3 md:p-6 max-w-7xl mx-auto page-enter @yield('main-class')">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
@stack('scripts')
</body>
</html>
