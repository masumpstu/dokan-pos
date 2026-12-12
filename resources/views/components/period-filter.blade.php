@props(['default' => 'month', 'extra' => null])
@php($p = request('from') || request('to') ? 'custom' : request('period', $default))
<form class="card card-pad mb-4 flex flex-wrap items-center gap-2 no-print" x-data="{custom: {{ $p === 'custom' ? 'true' : 'false' }}}">
    <div class="pill-tabs">
        @foreach(\App\Support\Period::LABELS as $k => $l)
            <a href="{{ request()->fullUrlWithQuery(['period' => $k, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ $p === $k ? 'active' : '' }}">{{ __($l) }}</a>
        @endforeach
        <button type="button" :class="custom && 'active'" @click="custom=!custom">{{ __('তারিখ বাছাই') }}</button>
    </div>
    <div x-show="custom" x-cloak class="flex items-center gap-2"><x-date-range/><button class="btn btn-sm btn-dark">{{ __('দেখুন') }}</button></div>
    @foreach(request()->except(['period', 'from', 'to', 'page', 'export']) as $k => $v)@if(!is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
    {{ $extra ?? '' }}{{ $slot }}
</form>
