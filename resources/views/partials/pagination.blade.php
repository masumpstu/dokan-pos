@if ($paginator->hasPages())
<nav class="flex flex-wrap items-center justify-between gap-2 text-sm">
    <div class="muted">{{ num($paginator->firstItem()) }}–{{ num($paginator->lastItem()) }} / {{ num($paginator->total()) }}</div>
    <div class="flex flex-wrap gap-1">
        @if ($paginator->onFirstPage())<span class="btn btn-sm btn-light opacity-40">‹</span>@else<a class="btn btn-sm btn-light" href="{{ $paginator->previousPageUrl() }}">‹</a>@endif
        @foreach ($elements as $element)
            @if (is_string($element))<span class="btn btn-sm btn-light opacity-50">…</span>@endif
            @if (is_array($element))@foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())<span class="btn btn-sm btn-dark">{{ num($page) }}</span>@else<a class="btn btn-sm btn-light" href="{{ $url }}">{{ num($page) }}</a>@endif
            @endforeach @endif
        @endforeach
        @if ($paginator->hasMorePages())<a class="btn btn-sm btn-light" href="{{ $paginator->nextPageUrl() }}">›</a>@else<span class="btn btn-sm btn-light opacity-40">›</span>@endif
    </div>
</nav>
@endif
