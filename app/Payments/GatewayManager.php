<?php

namespace App\Payments;

use App\Models\GatewayPayment;
use App\Models\OnlineOrder;
use App\Models\Shop;
use App\Models\ShopNotification;
use App\Models\Topup;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Online payments through:
 *  - "paygate": the PayGate system (pay.shohayok.com-style) built earlier — REST /api/v1/payments + signed webhooks
 *  - "custom":  any REST payment API, configured with URL/header/body templates and JSON paths
 *  - "manual":  no online gateway (customers send money and enter a TrxID, admin approves)
 *
 * Platform payments (SMS, packages) use the super admin's gateway. Storefront orders use the shop's own gateway when the
 * shop has configured one, otherwise the platform gateway.
 */
class GatewayManager
{
    public static function platformConfig(): array
    {
        return ['driver' => Settings::platform('payment_gateway', 'manual'), 'url' => Settings::platform('paygate_url'),
            'secret' => Settings::platform('paygate_secret'), 'webhook_secret' => Settings::platform('paygate_webhook_secret'),
            'custom' => Settings::json('custom_gateway')];
    }

    public static function shopConfig(Shop $shop): ?array
    {
        $c = Tenant::as($shop, fn () => Settings::json('shop_gateway'));

        return ! empty($c['driver']) && $c['driver'] !== 'none' ? $c + ['url' => $c['url'] ?? '', 'secret' => $c['secret'] ?? '', 'webhook_secret' => $c['webhook_secret'] ?? '', 'custom' => $c['custom'] ?? []] : null;
    }

    /** Can this shop's storefront take online payments? */
    public static function onlineAvailable(Shop $shop): bool
    {
        return static::shopConfig($shop) !== null || static::platformConfig()['driver'] !== 'manual';
    }

    protected function configFor(GatewayPayment $p): array
    {
        if ($p->scope === 'shop' && $p->shop && ($c = static::shopConfig($p->shop))) {
            return $c;
        }

        return static::platformConfig();
    }

    /** Starts a payment for a top-up / package renewal (platform) or a storefront order (shop or platform). */
    public function start($payable): GatewayPayment
    {
        $shop = Shop::find($payable->shop_id);
        $scope = 'platform';
        $cfg = static::platformConfig();
        if ($payable instanceof OnlineOrder && ($sc = static::shopConfig($shop))) {
            $scope = 'shop';
            $cfg = $sc;
        }
        if (($cfg['driver'] ?? 'manual') === 'manual') {
            throw new \RuntimeException(__('অনলাইন পেমেন্ট গেটওয়ে চালু নেই।'));
        }
        $p = GatewayPayment::create([
            'shop_id' => $shop?->id, 'payable_type' => $payable->getMorphClass(), 'payable_id' => $payable->id, 'scope' => $scope,
            'gateway' => $cfg['driver'], 'reference' => 'DP'.now()->format('ymd').strtoupper(Str::random(10)), 'amount' => $payable instanceof OnlineOrder ? $payable->total : $payable->amount,
        ]);
        $ctx = [
            'amount' => (float) $p->amount, 'reference' => $p->reference,
            'customer_name' => $payable instanceof OnlineOrder ? $payable->customer_name : ($shop?->name ?? ''),
            'customer_phone' => $payable instanceof OnlineOrder ? $payable->phone : ($shop?->phone ?? ''),
            'description' => $payable instanceof OnlineOrder ? __('অর্ডার').' '.$payable->number : __(Topup::TYPES[$payable->type] ?? 'পেমেন্ট'),
            'success_url' => route('payment.return', $p->reference), 'cancel_url' => route('payment.return', [$p->reference, 'cancel' => 1]),
            'callback_url' => route('payment.webhook', $p->reference),
        ];
        [$gid, $url, $raw] = $cfg['driver'] === 'paygate' ? $this->paygateCreate($cfg, $ctx) : $this->customCreate($cfg['custom'] ?? [], $ctx);
        $p->update(['gateway_id' => $gid, 'checkout_url' => $url, 'raw' => ['create' => $raw]]);
        if (! $url) {
            $p->update(['status' => 'failed']);
            throw new \RuntimeException(__('গেটওয়ে থেকে পেমেন্ট লিংক পাওয়া যায়নি।'));
        }

        return $p;
    }

    protected function paygateCreate(array $cfg, array $ctx): array
    {
        $r = Http::timeout(25)->withToken($cfg['secret'])->acceptJson()->post(rtrim($cfg['url'], '/').'/api/v1/payments', [
            'amount' => $ctx['amount'], 'reference' => $ctx['reference'], 'customer_name' => $ctx['customer_name'], 'customer_phone' => $ctx['customer_phone'],
            'description' => $ctx['description'], 'success_url' => $ctx['success_url'], 'cancel_url' => $ctx['cancel_url'], 'webhook_url' => $ctx['callback_url'],
            'metadata' => ['source' => 'dokan-pos'],
        ]);

        return [$r->json('data.id'), $r->json('data.checkout_url'), $r->json() ?? $r->body()];
    }

    /** Custom REST gateway: placeholders {amount} {reference} {customer_name} {customer_phone} {description} {success_url} {cancel_url} {callback_url} */
    protected function customCreate(array $c, array $ctx): array
    {
        $fill = function ($tpl) use ($ctx) {
            return strtr((string) $tpl, array_combine(array_map(fn ($k) => '{'.$k.'}', array_keys($ctx)), array_map('strval', array_values($ctx))));
        };
        $headers = json_decode($fill($c['headers'] ?? '{}'), true) ?: [];
        $body = json_decode($fill($c['body'] ?? '{}'), true) ?: [];
        $req = Http::timeout(25)->withHeaders($headers)->acceptJson();
        $r = strtoupper($c['method'] ?? 'POST') === 'GET' ? $req->get($fill($c['create_url'] ?? ''), $body)
            : (($c['format'] ?? 'json') === 'form' ? $req->asForm()->post($fill($c['create_url'] ?? ''), $body) : $req->post($fill($c['create_url'] ?? ''), $body));
        $json = $r->json() ?? [];

        return [Arr::get($json, $c['id_path'] ?? 'id'), Arr::get($json, $c['url_path'] ?? 'checkout_url'), $json ?: $r->body()];
    }

    /** Asks the gateway whether a payment is paid (never trusts the browser redirect). */
    public function verify(GatewayPayment $p): string
    {
        if ($p->status === 'paid') {
            return 'paid';
        }
        $cfg = $this->configFor($p);
        try {
            if ($cfg['driver'] === 'paygate') {
                $r = Http::timeout(20)->withToken($cfg['secret'])->acceptJson()->get(rtrim($cfg['url'], '/').'/api/v1/payments/'.($p->gateway_id ?: $p->reference));
                $status = (string) $r->json('data.status');
                $amount = (float) $r->json('data.amount');
                $paid = $status === 'paid' && abs($amount - (float) $p->amount) < 0.01;
                $failed = in_array($status, ['failed', 'cancelled', 'expired']);
                $raw = $r->json();
            } else {
                $c = $cfg['custom'] ?? [];
                $url = strtr((string) ($c['verify_url'] ?? ''), ['{id}' => (string) $p->gateway_id, '{reference}' => $p->reference]);
                $headers = json_decode(strtr((string) ($c['headers'] ?? '{}'), ['{reference}' => $p->reference]), true) ?: [];
                $r = Http::timeout(20)->withHeaders($headers)->acceptJson()->get($url);
                $status = (string) Arr::get($r->json() ?? [], $c['status_path'] ?? 'status');
                $paidValues = array_map('trim', explode(',', strtolower($c['paid_values'] ?? 'paid,success,completed')));
                $paid = in_array(strtolower($status), $paidValues, true);
                if ($paid && ! empty($c['amount_path'])) {
                    $paid = abs((float) Arr::get($r->json() ?? [], $c['amount_path']) - (float) $p->amount) < 0.01;
                }
                $failed = in_array(strtolower($status), ['failed', 'cancelled', 'canceled', 'expired'], true);
                $raw = $r->json() ?? $r->body();
            }
        } catch (\Throwable $e) {
            return $p->status;
        }
        $p->update(['raw' => array_merge((array) $p->raw, ['verify' => $raw])]);
        if ($paid) {
            $this->markPaid($p);
        } elseif ($failed) {
            $p->update(['status' => 'failed']);
        }

        return $p->fresh()->status;
    }

    public function markPaid(GatewayPayment $p): void
    {
        DB::transaction(function () use ($p) {
            $p = GatewayPayment::lockForUpdate()->find($p->id);
            if ($p->status === 'paid') {
                return;
            }
            $p->update(['status' => 'paid', 'paid_at' => now()]);
            $payable = $p->payable_type === 'online_order' ? OnlineOrder::withoutGlobalScopes()->find($p->payable_id) : Topup::withoutGlobalScopes()->find($p->payable_id);
            if ($payable instanceof Topup) {
                $payable->update(['gateway_ref' => $p->reference, 'trx_id' => $payable->trx_id ?: $p->gateway_id]);
                $payable->fulfil();
            } elseif ($payable instanceof OnlineOrder) {
                $payable->update(['payment_status' => 'paid', 'payment_ref' => $p->reference]);
                ShopNotification::notify($payable->shop_id, 'online_order', __('অনলাইন পেমেন্ট পাওয়া গেছে').' '.$payable->number, taka($p->amount), null, 'pay-'.$p->id);
            }
        });
    }

    /** Webhook: verifies the signature when a secret is set, then re-checks the status with the gateway API. */
    public function webhook(Request $request, GatewayPayment $p): bool
    {
        $cfg = $this->configFor($p);
        $secret = $cfg['driver'] === 'paygate' ? ($cfg['webhook_secret'] ?? '') : ($cfg['custom']['webhook_secret'] ?? '');
        if ($secret) {
            if ($cfg['driver'] === 'paygate') {
                parse_str(str_replace(',', '&', (string) $request->header('X-PayGate-Signature')), $sig);
                $ok = isset($sig['t'], $sig['v1']) && abs(time() - (int) $sig['t']) < 300
                    && hash_equals(hash_hmac('sha256', $sig['t'].'.'.$request->getContent(), $secret), $sig['v1']);
            } else {
                $header = $cfg['custom']['signature_header'] ?? 'X-Signature';
                $ok = hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header($header));
            }
            if (! $ok) {
                return false;
            }
        }
        $this->verify($p);

        return true;
    }
}
