<?php

namespace App\Services\Sms;

use App\Models\Shop;
use App\Models\SmsLog;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pluggable SMS gateway. Driver and credentials are set by the super admin (Settings: sms_driver, sms_config).
 * Supported: log (testing), bulksmsbd, greenweb, alpha, mimsms, custom (any GET/POST HTTP API with placeholders).
 */
class SmsService
{
    public static function drivers(): array
    {
        return [
            'log' => ['label' => 'Log only (টেস্ট)', 'fields' => []],
            'bulksmsbd' => ['label' => 'BulkSMSBD', 'fields' => ['api_key', 'sender_id']],
            'greenweb' => ['label' => 'Greenweb', 'fields' => ['token']],
            'alpha' => ['label' => 'Alpha SMS (alpha.net.bd)', 'fields' => ['api_key', 'sender_id']],
            'mimsms' => ['label' => 'MiMSMS', 'fields' => ['username', 'api_key', 'sender_id']],
            'custom' => ['label' => 'Custom HTTP API', 'fields' => ['url', 'method', 'params', 'success_contains']],
        ];
    }

    public static function normalize(string $phone): string
    {
        $p = preg_replace('/\D/', '', strtr($phone, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9))));
        if (str_starts_with($p, '880')) {
            $p = substr($p, 2);
        } elseif (str_starts_with($p, '88')) {
            $p = substr($p, 2);
        }

        return $p;
    }

    public static function segments(string $message): int
    {
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $message);
        $len = mb_strlen($message);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return $len <= $single ? 1 : (int) ceil($len / $multi);
    }

    /**
     * Sends to one or many numbers. When $shop is given, the shop's SMS balance is checked and charged per segment.
     * Returns ['sent' => n, 'failed' => n, 'error' => ?string].
     */
    public function send(array|string $phones, string $message, string $type = 'general', ?Shop $shop = null): array
    {
        $phones = array_values(array_unique(array_filter(array_map([static::class, 'normalize'], (array) $phones), fn ($p) => preg_match('/^01\d{9}$/', $p))));
        if (! $phones) {
            return ['sent' => 0, 'failed' => 0, 'error' => 'কোনো সঠিক মোবাইল নম্বর নেই'];
        }
        $seg = static::segments($message);
        if ($shop) {
            $need = $seg * count($phones);
            if ($shop->sms_balance < $need) {
                return ['sent' => 0, 'failed' => count($phones), 'error' => "এসএমএস ব্যালান্স কম (দরকার {$need}, আছে {$shop->sms_balance})"];
            }
        }
        $sent = $failed = 0;
        foreach (array_chunk($phones, 100) as $chunk) {
            [$ok, $resp] = $this->dispatch($chunk, $message);
            foreach ($chunk as $p) {
                SmsLog::create(['shop_id' => $shop?->id, 'phone' => $p, 'message' => $message, 'type' => $type, 'segments' => $seg,
                    'status' => $ok ? 'sent' : 'failed', 'response' => mb_substr((string) $resp, 0, 1000)]);
            }
            $ok ? $sent += count($chunk) : $failed += count($chunk);
        }
        if ($shop && $sent) {
            $shop->decrement('sms_balance', $sent * $seg);
        }

        return ['sent' => $sent, 'failed' => $failed, 'error' => $failed ? 'কিছু এসএমএস যায়নি' : null];
    }

    /** @return array{0: bool, 1: string} */
    protected function dispatch(array $phones, string $message): array
    {
        $driver = Settings::platform('sms_driver', 'log');
        $c = Settings::json('sms_config');
        $to88 = implode(',', array_map(fn ($p) => '88'.$p, $phones));
        try {
            switch ($driver) {
                case 'bulksmsbd':
                    $r = Http::timeout(20)->asForm()->post('https://bulksmsbd.net/api/smsapi', ['api_key' => $c['api_key'] ?? '', 'type' => 'text',
                        'number' => $to88, 'senderid' => $c['sender_id'] ?? '', 'message' => $message]);

                    return [str_contains($r->body(), '202'), $r->body()];
                case 'greenweb':
                    $r = Http::timeout(20)->asForm()->post('https://api.greenweb.com.bd/api.php', ['token' => $c['token'] ?? '',
                        'to' => implode(',', $phones), 'message' => $message]);

                    return [str_contains($r->body(), 'Ok'), $r->body()];
                case 'alpha':
                    $r = Http::timeout(20)->asForm()->post('https://api.sms.net.bd/sendsms', ['api_key' => $c['api_key'] ?? '',
                        'msg' => $message, 'to' => $to88, 'sender_id' => $c['sender_id'] ?? '']);

                    return [($r->json('error') ?? 1) == 0, $r->body()];
                case 'mimsms':
                    $r = Http::timeout(20)->asJson()->post('https://api.mimsms.com/api/SmsSending/SMS', ['UserName' => $c['username'] ?? '',
                        'Apikey' => $c['api_key'] ?? '', 'MobileNumber' => $to88, 'SenderName' => $c['sender_id'] ?? '',
                        'TransactionType' => 'T', 'Message' => $message]);

                    return [$r->successful() && str_contains(strtolower($r->body()), 'success'), $r->body()];
                case 'custom':
                    $params = [];
                    foreach (preg_split('/\r?\n/', (string) ($c['params'] ?? '')) as $line) {
                        if (str_contains($line, '=')) {
                            [$k, $v] = array_map('trim', explode('=', $line, 2));
                            $params[$k] = str_replace(['{phone}', '{phone88}', '{message}'], [implode(',', $phones), $to88, $message], $v);
                        }
                    }
                    $r = strtoupper($c['method'] ?? 'GET') === 'POST'
                        ? Http::timeout(20)->asForm()->post($c['url'] ?? '', $params)
                        : Http::timeout(20)->get($c['url'] ?? '', $params);
                    $needle = $c['success_contains'] ?? '';

                    return [$r->successful() && ($needle === '' || str_contains($r->body(), $needle)), $r->body()];
                default:
                    Log::info('[SMS] '.implode(',', $phones).': '.$message);

                    return [true, 'logged'];
            }
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }
}
