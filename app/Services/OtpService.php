<?php

namespace App\Services;

use App\Models\Otp;
use App\Services\Sms\SmsService;
use App\Support\Settings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class OtpService
{
    public function __construct(protected SmsService $sms) {}

    /** Returns null on success, or an error message. */
    public function send(string $phone, string $purpose): ?string
    {
        $phone = SmsService::normalize($phone);
        $key = 'otp:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return 'অনেকবার চেষ্টা হয়েছে। '.RateLimiter::availableIn($key).' সেকেন্ড পরে আবার চেষ্টা করুন।';
        }
        RateLimiter::hit($key, 300);
        $len = config('dokan.otp.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $len - 1), $len, '0', STR_PAD_LEFT);
        Otp::where('phone', $phone)->where('purpose', $purpose)->whereNull('used_at')->delete();
        Otp::create(['phone' => $phone, 'purpose' => $purpose, 'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(config('dokan.otp.ttl_minutes', 5))]);
        $site = Settings::platform('site_name');
        $r = $this->sms->send($phone, "{$site}: আপনার ভেরিফিকেশন কোড {$code}। কাউকে বলবেন না।", 'otp');
        if (app()->isLocal() || Settings::platform('sms_driver') === 'log') {
            session()->flash('otp_debug', $code); // visible only while SMS driver is "log" (testing)
        }

        return $r['sent'] ? null : ($r['error'] ?? 'এসএমএস পাঠানো যায়নি');
    }

    /** Same as send() but the code goes to an e-mail address (SMTP set by the super admin). */
    public function sendEmail(string $email, string $purpose): ?string
    {
        $email = strtolower(trim($email));
        $key = 'otp:'.$email;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return 'অনেকবার চেষ্টা হয়েছে। '.RateLimiter::availableIn($key).' সেকেন্ড পরে আবার চেষ্টা করুন।';
        }
        RateLimiter::hit($key, 300);
        $len = config('dokan.otp.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $len - 1), $len, '0', STR_PAD_LEFT);
        Otp::where('phone', $email)->where('purpose', $purpose)->whereNull('used_at')->delete();
        Otp::create(['phone' => $email, 'purpose' => $purpose, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(config('dokan.otp.ttl_minutes', 5))]);
        $site = Settings::platform('site_name');
        try {
            \Illuminate\Support\Facades\Mail::raw("{$site}\n\nআপনার ভেরিফিকেশন কোড: {$code}\nYour verification code: {$code}\n\n৫ মিনিটের মধ্যে ব্যবহার করুন। কাউকে বলবেন না।",
                fn ($m) => $m->to($email)->subject("{$site} — {$code}"));
        } catch (\Throwable $e) {
            report($e);

            return 'ইমেইল পাঠানো যায়নি। অ্যাডমিনকে SMTP সেটিং ঠিক করতে বলুন।';
        }
        if (app()->isLocal() || config('mail.default') === 'log') {
            session()->flash('otp_debug', $code);
        }

        return null;
    }

    public function verify(string $phone, string $purpose, string $code): bool
    {
        $phone = str_contains($phone, '@') ? strtolower(trim($phone)) : SmsService::normalize($phone);
        $otp = Otp::where('phone', $phone)->where('purpose', $purpose)->whereNull('used_at')->latest()->first();
        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= config('dokan.otp.max_attempts', 5)) {
            return false;
        }
        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }
        $otp->update(['used_at' => now()]);

        return true;
    }
}
