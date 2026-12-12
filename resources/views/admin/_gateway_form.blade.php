{{-- shared by super admin (platform gateway) and shops (own gateway for storefront orders); $prefix = input name prefix, $g = current values --}}
<div class="space-y-3" x-data="{d: '{{ $g['driver'] ?? 'manual' }}'}">
    <div class="grid grid-cols-3 gap-2">@foreach($drivers as $k => $l)<label class="p-3 border rounded-xl text-center cursor-pointer text-sm" style="border-color:var(--line)" :class="d==='{{ $k }}' && 'ring-2 ring-[var(--primary)]'"><input type="radio" class="hidden" name="{{ $driverName }}" value="{{ $k }}" x-model="d">{{ __($l) }}</label>@endforeach</div>
    <div x-show="d==='paygate'" class="space-y-2 p-3 rounded-xl" style="background:color-mix(in srgb,var(--primary) 5%,transparent)">
        <p class="text-sm">{{ __('আপনার PayGate (বিকাশ/নগদ/Bangla QR/কার্ড) সাইটের মার্চেন্ট প্যানেল → Developer থেকে Secret key নিন।') }}</p>
        <div><label class="label">PayGate URL</label><input class="input" name="{{ $prefix['url'] }}" value="{{ $g['url'] ?? '' }}" placeholder="https://pay.yourdomain.com"></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">Secret key (sk_...)</label><input class="input" type="password" name="{{ $prefix['secret'] }}" placeholder="{{ !empty($g['secret']) ? '•••••• '.__('সেভ করা আছে') : '' }}"></div>
        <div><label class="label">Webhook secret</label><input class="input" type="password" name="{{ $prefix['webhook_secret'] }}" placeholder="{{ !empty($g['webhook_secret']) ? '•••••• '.__('সেভ করা আছে') : '' }}"></div></div>
        <p class="text-xs muted">{{ __('প্রতিটি পেমেন্টে webhook URL অটোমেটিক পাঠানো হয়, আলাদা করে বসাতে হবে না।') }}</p>
    </div>
    <div x-show="d==='custom'" class="space-y-2 p-3 rounded-xl" style="background:color-mix(in srgb,var(--primary) 5%,transparent)">
        <p class="text-sm">{{ __('যেকোনো REST পেমেন্ট API যুক্ত করুন। ব্যবহারযোগ্য প্লেসহোল্ডার') }}: <code class="text-xs">{amount} {reference} {customer_name} {customer_phone} {description} {success_url} {cancel_url} {callback_url}</code></p>
        @php($c = $g['custom'] ?? [])
        <div class="grid grid-cols-3 gap-2"><div class="col-span-2"><label class="label">{{ __('পেমেন্ট তৈরির URL') }}</label><input class="input" name="{{ $prefix['custom'] }}[create_url]" value="{{ $c['create_url'] ?? '' }}"></div>
            <div><label class="label">Method / Format</label><div class="flex gap-1"><select class="input" name="{{ $prefix['custom'] }}[method]"><option>POST</option><option @selected(($c['method'] ?? '') === 'GET')>GET</option></select><select class="input" name="{{ $prefix['custom'] }}[format]"><option value="json">JSON</option><option value="form" @selected(($c['format'] ?? '') === 'form')>Form</option></select></div></div></div>
        <div><label class="label">Headers (JSON)</label><textarea class="input font-mono text-xs" rows="2" name="{{ $prefix['custom'] }}[headers]" placeholder='{"Authorization":"Bearer XXXX"}'>{{ $c['headers'] ?? '' }}</textarea></div>
        <div><label class="label">Body (JSON)</label><textarea class="input font-mono text-xs" rows="3" name="{{ $prefix['custom'] }}[body]" placeholder='{"amount":"{amount}","invoice":"{reference}","success_url":"{success_url}","cancel_url":"{cancel_url}","ipn_url":"{callback_url}"}'>{{ $c['body'] ?? '' }}</textarea></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">{{ __('উত্তরে চেকআউট URL-এর পাথ') }}</label><input class="input" name="{{ $prefix['custom'] }}[url_path]" value="{{ $c['url_path'] ?? 'data.checkout_url' }}"></div>
            <div><label class="label">{{ __('উত্তরে পেমেন্ট ID-র পাথ') }}</label><input class="input" name="{{ $prefix['custom'] }}[id_path]" value="{{ $c['id_path'] ?? 'data.id' }}"></div>
            <div class="col-span-2"><label class="label">{{ __('স্ট্যাটাস যাচাইয়ের URL') }} ({id} {reference})</label><input class="input" name="{{ $prefix['custom'] }}[verify_url]" value="{{ $c['verify_url'] ?? '' }}"></div>
            <div><label class="label">{{ __('স্ট্যাটাসের পাথ') }}</label><input class="input" name="{{ $prefix['custom'] }}[status_path]" value="{{ $c['status_path'] ?? 'data.status' }}"></div>
            <div><label class="label">{{ __('পরিশোধিত মান (কমা দিয়ে)') }}</label><input class="input" name="{{ $prefix['custom'] }}[paid_values]" value="{{ $c['paid_values'] ?? 'paid,success,completed' }}"></div>
            <div><label class="label">{{ __('টাকার পাথ (মিলিয়ে দেখতে)') }}</label><input class="input" name="{{ $prefix['custom'] }}[amount_path]" value="{{ $c['amount_path'] ?? '' }}"></div>
            <div><label class="label">Webhook HMAC secret / header</label><div class="flex gap-1"><input class="input" type="password" name="{{ $prefix['custom'] }}[webhook_secret]" placeholder="{{ !empty($c['webhook_secret']) ? '••••' : '' }}"><input class="input" name="{{ $prefix['custom'] }}[signature_header]" value="{{ $c['signature_header'] ?? 'X-Signature' }}"></div></div></div>
    </div>
</div>
