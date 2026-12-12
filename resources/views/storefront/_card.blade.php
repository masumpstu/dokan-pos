<div class="sf-card card overflow-hidden flex flex-col">
    <a href="{{ store_url('product/'.$p->id) }}"><img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="aspect-square w-full object-cover" loading="lazy"></a>
    <div class="p-3 flex flex-col flex-1">
        <a href="{{ store_url('product/'.$p->id) }}" class="font-semibold leading-snug line-clamp-2 hover:underline">{{ $p->name }}</a>
        <div class="mt-auto pt-2 flex items-center justify-between gap-2">
            <div><span class="font-bold text-lg" style="color:var(--primary)">{{ taka($p->storePrice(), 0) }}</span>
                @if($p->online_price && $p->online_price < $p->sale_price)<span class="text-xs muted line-through">{{ taka($p->sale_price, 0) }}</span>@endif</div>
            @if($p->track_stock && $p->stock <= 0)<span class="badge badge-red">{{ __('স্টক নেই') }}</span>
            @elseif($p->has_variants)<a href="{{ store_url('product/'.$p->id) }}" class="btn btn-sm btn-dark">{{ __('বাছাই') }}</a>
            @else<button class="btn btn-sm btn-dark" @click="add({{ $p->id }}, null)">+ {{ __('কার্ট') }}</button>@endif
        </div>
    </div>
</div>
