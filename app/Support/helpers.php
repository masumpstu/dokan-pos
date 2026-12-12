<?php

use App\Support\BanglaDate;
use App\Support\Settings;
use App\Support\Tenant;
use Carbon\CarbonInterface;

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('shop')) {
    function shop(): ?App\Models\Shop
    {
        return Tenant::shop();
    }
}

if (! function_exists('numeral_mode')) {
    function numeral_mode(): string
    {
        $c = request()->cookie('numerals');

        if (in_array($c, ['bn', 'en'], true)) {
            return $c;
        }

        return app()->getLocale() === 'en' ? 'en' : (string) setting('numerals', 'bn');
    }
}

if (! function_exists('num')) {
    /** Number in Bangla or English digits, by the numeral setting / visitor toggle. */
    function num($value): string
    {
        return numeral_mode() === 'bn' ? BanglaDate::digits($value) : (string) $value;
    }
}

if (! function_exists('lakh_format')) {
    /** 1234567.5 -> "12,34,567.50" (South-Asian grouping) */
    function lakh_format($amount, int $decimals = 2): string
    {
        $amount = round((float) $amount, $decimals);
        $neg = $amount < 0;
        $parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
        $int = $parts[0];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }
        $out = $int.(isset($parts[1]) && $decimals > 0 ? '.'.$parts[1] : '');

        return ($neg ? '-' : '').$out;
    }
}

if (! function_exists('taka')) {
    function taka($amount, int $decimals = 2): string
    {
        $a = (float) $amount;

        return ($a < -0.004 ? '-' : '').setting('currency', '৳').num(lakh_format(abs($a), $decimals));
    }
}

if (! function_exists('qty')) {
    function qty($q): string
    {
        $q = (float) $q;

        return num(floor($q) == $q ? (string) (int) $q : rtrim(rtrim(number_format($q, 3, '.', ''), '0'), '.'));
    }
}

if (! function_exists('bdate')) {
    function bdate($d, bool $time = true): string
    {
        if (! $d) {
            return '—';
        }
        $d = $d instanceof CarbonInterface ? $d : \Illuminate\Support\Carbon::parse($d);
        $d = $d->copy()->timezone(config('app.timezone'));
        if (numeral_mode() !== 'bn') {
            return $d->format($time ? 'd M Y, h:i A' : 'd M Y');
        }
        $s = BanglaDate::format($d, $time);
        if (! $time && setting('show_bangla_year') === '1') {
            $s .= ' ('.BanglaDate::banglaString($d).')';
        }

        return $s;
    }
}

if (! function_exists('upload_url')) {
    function upload_url(?string $path, ?string $fallback = null): ?string
    {
        return $path ? asset('uploads/'.$path) : $fallback;
    }
}

if (! function_exists('store_upload')) {
    /** Saves an uploaded file under public/uploads/{folder} (works on cPanel without storage:link). */
    function store_upload(\Illuminate\Http\UploadedFile $file, string $folder): string
    {
        $folder = trim($folder, '/').'/'.(Tenant::id() ?: 'platform');
        $name = Illuminate\Support\Str::random(20).'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $file->move(public_path('uploads/'.$folder), $name);

        return $folder.'/'.$name;
    }
}

if (! function_exists('can_do')) {
    function can_do(string $permission): bool
    {
        $u = auth()->user();

        return $u && $u->canDo($permission);
    }
}

if (! function_exists('pay_label')) {
    function pay_label(?string $m): string
    {
        return ['cash' => 'নগদ', 'due' => 'বাকি', 'partial' => 'আংশিক', 'bkash' => 'বিকাশ', 'nagad' => 'নগদ (MFS)', 'rocket' => 'রকেট',
            'card' => 'কার্ড', 'bank' => 'ব্যাংক', 'online' => 'অনলাইন'][$m] ?? (string) $m;
    }
}

if (! function_exists('t')) {
    /** Bilingual inline helper: t('বাংলা', 'English') picks by current locale. */
    function t(string $bn, string $en): string
    {
        return app()->getLocale() === 'en' ? $en : $bn;
    }
}

if (! function_exists('toEn')) {
    /** Converts Bangla digits typed in inputs to English digits ("১২৫.৫০" -> "125.50"). */
    function toEn($v)
    {
        return is_string($v) ? str_replace(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯', ','], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', ''], trim($v)) : $v;
    }
}

if (! function_exists('store_url')) {
    /** URL inside the current storefront (works for /s/slug, subdomain and custom domain). */
    function store_url(string $path = ''): string
    {
        $base = app()->bound('store.base') ? app('store.base') : (shop()?->storeUrl() ?? url('/'));

        return rtrim($base, '/').'/'.ltrim($path, '/');
    }
}
