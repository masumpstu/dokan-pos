<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value settings. Shop settings fall back to platform settings, which fall back to defaults().
 * Settings::get() reads for the current shop; Settings::platform() reads platform-wide values only.
 */
class Settings
{
    public static function defaults(): array
    {
        return [
            // Platform (super admin)
            'site_name' => 'দোকান হিসাব',
            'support_whatsapp' => '8801558912152',
            'support_phone' => '01558912152',
            'login_password' => '1',     // phone/email + password login
            'login_email' => '1',        // allow e-mail as login id
            'login_otp' => '1',          // OTP login via SMS
            'login_email_otp' => '0',    // OTP login via e-mail (needs SMTP)
            'mail_host' => '', 'mail_port' => '587', 'mail_username' => '', 'mail_password' => '', 'mail_encryption' => 'tls', 'mail_from' => '',
            'register_otp' => '1',       // require phone OTP on registration
            'allow_registration' => '1',
            'trial_days' => '14',
            'sms_driver' => 'log',
            'sms_config' => '{}',
            'sms_price' => '0.35',
            'payment_gateway' => 'manual', // manual | paygate | custom
            'paygate_url' => '',
            'paygate_secret' => '',
            'paygate_webhook_secret' => '',
            'custom_gateway' => '{}',
            'manual_payment_info' => 'বিকাশ/নগদ (পার্সোনাল): 01558912152 — Send Money করে TrxID দিন।',
            'cron_token' => '',
            'training_videos' => '[]',
            // Shop profile / business
            'currency' => '৳',
            'vat_percent' => '0',
            'invoice_prefix' => 'INV-',
            'purchase_prefix' => 'PUR-',
            'language' => 'bn',
            'allow_negative_stock' => '0',
            // Printer
            'printer_type' => '80mm', // 58mm | 80mm | a4
            'invoice_header' => '',
            'invoice_footer' => 'আমাদের থেকে কেনার জন্য ধন্যবাদ!',
            'invoice_show_logo' => '1',
            // Appearance
            'theme' => 'blue',
            'color_primary' => '#2563eb',
            'color_secondary' => '#16a34a',
            'color_bg' => '#f6f4ef',
            'color_surface' => '#ffffff',
            'color_text' => '#1f2933',
            'font_heading' => 'Tiro Bangla',
            'font_body' => 'Tiro Bangla',
            'custom_font_name' => '',
            'custom_font_file' => null,
            'font_size_desktop' => '16',
            'font_size_mobile' => '15',
            'line_height' => '1.75',
            'numerals' => 'bn',
            'dark_mode_default' => '0',
            'show_bangla_year' => '0',
            'radius' => '14',
            'favicon' => null,
            'header_image' => null,
            // Online store
            'store_enabled' => '1',
            'store_title' => '',
            'store_tagline' => '',
            'store_theme' => 'classic',
            'store_banner' => null,
            'store_meta_title' => '',
            'store_meta_description' => '',
            'store_delivery_charge_inside' => '60',
            'store_delivery_charge_outside' => '120',
            'store_cod' => '1',
            'store_online_payment' => '0',
            'store_facebook' => '',
            'store_whatsapp' => '',
            'store_map_embed' => '',
            'courier' => '{}',
            'shop_gateway' => '{}',
        ];
    }

    /** Keys only the super admin may change. */
    public static function platformKeys(): array
    {
        return ['site_name', 'support_whatsapp', 'support_phone', 'login_password', 'login_email', 'login_otp', 'login_email_otp', 'register_otp', 'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption', 'mail_from',
            'allow_registration', 'trial_days', 'sms_driver', 'sms_config', 'sms_price', 'payment_gateway', 'paygate_url',
            'paygate_secret', 'paygate_webhook_secret', 'custom_gateway', 'manual_payment_info', 'cron_token', 'training_videos'];
    }

    public static function appearanceKeys(): array
    {
        return ['theme', 'color_primary', 'color_secondary', 'color_bg', 'color_surface', 'color_text', 'font_heading', 'font_body',
            'font_size_desktop', 'font_size_mobile', 'line_height', 'numerals', 'dark_mode_default', 'show_bangla_year', 'radius'];
    }

    public static function themes(): array
    {
        return [
            'blue' => ['name' => 'নীল (ডিফল্ট)', 'color_primary' => '#2563eb', 'color_secondary' => '#16a34a', 'color_bg' => '#f6f4ef'],
            'green' => ['name' => 'সবুজ', 'color_primary' => '#0f7a5a', 'color_secondary' => '#e2136e', 'color_bg' => '#f7f6f0'],
            'maroon' => ['name' => 'মেরুন', 'color_primary' => '#8e1b3b', 'color_secondary' => '#c79a3a', 'color_bg' => '#fbf6f1'],
            'teal' => ['name' => 'টিল', 'color_primary' => '#0e7c86', 'color_secondary' => '#ef6c3e', 'color_bg' => '#f4f8f7'],
            'purple' => ['name' => 'বেগুনি', 'color_primary' => '#5b3cc4', 'color_secondary' => '#e2136e', 'color_bg' => '#f7f5fb'],
            'charcoal' => ['name' => 'চারকোল', 'color_primary' => '#111827', 'color_secondary' => '#16a34a', 'color_bg' => '#f3f2ee'],
        ];
    }

    /** Fonts bundled with the app (no Google Fonts call needed). */
    public static function fonts(): array
    {
        return ['Tiro Bangla', 'Hind Siliguri', 'Noto Sans Bengali', 'Baloo Da 2', 'Anek Bangla'];
    }

    protected static function load(?int $shopId): array
    {
        return Cache::rememberForever('settings.'.($shopId ?: 'platform'), function () use ($shopId) {
            try {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->where('shop_id', $shopId)->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    public static function all(?int $shopId = null): array
    {
        $shopId ??= Tenant::id();
        $merged = array_merge(static::defaults(), array_filter(static::load(null), fn ($v) => $v !== null && $v !== ''));
        if ($shopId) {
            $shop = array_filter(static::load($shopId), fn ($v) => $v !== null && $v !== '');
            $merged = array_merge($merged, array_diff_key($shop, array_flip(static::platformKeys())));
        }

        return $merged;
    }

    public static function get(string $key, $default = null)
    {
        $all = static::all();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function platform(string $key, $default = null)
    {
        $all = array_merge(static::defaults(), static::load(null));

        return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function json(string $key): array
    {
        $v = in_array($key, static::platformKeys()) ? static::platform($key) : static::get($key);

        return is_array($v) ? $v : (json_decode((string) $v, true) ?: []);
    }

    public static function set(array $values, ?int $shopId = null): void
    {
        foreach ($values as $k => $v) {
            Setting::updateOrCreate(['shop_id' => $shopId, 'key' => $k], ['value' => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v]);
        }
        Cache::forget('settings.'.($shopId ?: 'platform'));
    }

    public static function setShop(array $values): void
    {
        static::set(array_diff_key($values, array_flip(static::platformKeys())), Tenant::id());
    }

    public static function resetAppearance(?int $shopId): void
    {
        Setting::where('shop_id', $shopId)->whereIn('key', static::appearanceKeys())->delete();
        Cache::forget('settings.'.($shopId ?: 'platform'));
    }
}
