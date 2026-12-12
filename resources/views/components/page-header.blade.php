@props(['title', 'subtitle' => null, 'back' => null])
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div class="flex items-center gap-2 min-w-0">
        @if($back)<a href="{{ $back }}" class="p-2 rounded-lg hover:bg-black/5 no-print">←</a>@endif
        <div class="min-w-0"><h1 class="text-xl md:text-2xl font-bold truncate">{{ $title }}</h1>@if($subtitle)<div class="muted text-sm">{{ $subtitle }}</div>@endif</div>
    </div>
    <div class="flex flex-wrap items-center gap-2 no-print">{{ $slot }}</div>
</div>
