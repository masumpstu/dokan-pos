@foreach(['success' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200 dark:border-emerald-800', 'error' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-200 dark:border-rose-800', 'info' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-200 dark:border-blue-800'] as $k => $cls)
    @if(session($k))
        <div x-data="{s:true}" x-show="s" x-init="setTimeout(()=>s=false,6000)" class="mb-4 border rounded-xl px-4 py-3 flex justify-between gap-3 {{ $cls }}"><div>{{ session($k) }}</div><button @click="s=false" class="opacity-60">✕</button></div>
    @endif
@endforeach
@if(session('otp_debug'))
    <div class="mb-4 border rounded-xl px-4 py-3 bg-amber-50 text-amber-900 border-amber-200">{{ __('টেস্ট মোড (SMS driver: log) — কোড') }}: <b>{{ session('otp_debug') }}</b></div>
@endif
@if($errors->any())
    <div class="mb-4 border rounded-xl px-4 py-3 bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-900/30 dark:text-rose-200">
        @foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
    </div>
@endif
