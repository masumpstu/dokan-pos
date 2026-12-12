<?php

namespace App\Services;

use App\Models\OnlineOrder;
use App\Support\Settings;
use Illuminate\Support\Facades\Http;

/**
 * Delivery partners. Credentials are saved per shop in Settings "courier" (JSON):
 *   steadfast: api_key, secret_key        (portal.packzy.com)
 *   redx:      token                      (openapi.redx.com.bd)
 *   pathao:    client_id, client_secret, username, password, store_id, sandbox
 */
class CourierService
{
    public const PARTNERS = ['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX'];

    public function config(): array
    {
        return Settings::json('courier');
    }

    /** @return array{ok: bool, tracking: ?string, message: string} */
    public function send(OnlineOrder $o, string $partner, array $extra = []): array
    {
        $c = $this->config()[$partner] ?? [];
        $cod = $o->payment_status === 'paid' ? 0 : (float) $o->total;
        try {
            switch ($partner) {
                case 'steadfast':
                    $r = Http::timeout(25)->withHeaders(['Api-Key' => $c['api_key'] ?? '', 'Secret-Key' => $c['secret_key'] ?? ''])->asJson()
                        ->post('https://portal.packzy.com/api/v1/create_order', ['invoice' => $o->number, 'recipient_name' => $o->customer_name,
                            'recipient_phone' => $o->phone, 'recipient_address' => $o->address, 'cod_amount' => $cod, 'note' => $o->note]);
                    $track = $r->json('consignment.tracking_code');

                    return ['ok' => $r->successful() && $track, 'tracking' => $track, 'message' => $r->body()];
                case 'redx':
                    $r = Http::timeout(25)->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.($c['token'] ?? '')])->asJson()
                        ->post('https://openapi.redx.com.bd/v1.0.0-beta/parcel', ['customer_name' => $o->customer_name, 'customer_phone' => $o->phone,
                            'delivery_area' => $extra['area_name'] ?? ($o->area === 'inside' ? 'Dhaka' : 'Outside'), 'delivery_area_id' => (int) ($extra['area_id'] ?? 0),
                            'customer_address' => $o->address, 'merchant_invoice_id' => $o->number, 'cash_collection_amount' => (string) $cod,
                            'parcel_weight' => (int) ($extra['weight'] ?? 500), 'value' => (float) $o->total]);
                    $track = $r->json('tracking_id');

                    return ['ok' => $r->successful() && $track, 'tracking' => $track, 'message' => $r->body()];
                case 'pathao':
                    $base = ! empty($c['sandbox']) ? 'https://courier-api-sandbox.pathao.com' : 'https://api-hermes.pathao.com';
                    $tok = Http::timeout(25)->asJson()->post("$base/aladdin/api/v1/issue-token", ['client_id' => $c['client_id'] ?? '', 'client_secret' => $c['client_secret'] ?? '',
                        'username' => $c['username'] ?? '', 'password' => $c['password'] ?? '', 'grant_type' => 'password'])->json('access_token');
                    if (! $tok) {
                        return ['ok' => false, 'tracking' => null, 'message' => 'Pathao token failed'];
                    }
                    $r = Http::timeout(25)->withToken($tok)->asJson()->post("$base/aladdin/api/v1/orders", ['store_id' => (int) ($c['store_id'] ?? 0),
                        'merchant_order_id' => $o->number, 'recipient_name' => $o->customer_name, 'recipient_phone' => $o->phone, 'recipient_address' => $o->address,
                        'recipient_city' => (int) ($extra['city_id'] ?? 0), 'recipient_zone' => (int) ($extra['zone_id'] ?? 0), 'delivery_type' => 48, 'item_type' => 2,
                        'item_quantity' => (int) $o->items->sum('qty'), 'item_weight' => (float) ($extra['weight'] ?? 0.5), 'amount_to_collect' => (int) round($cod)]);
                    $track = $r->json('data.consignment_id');

                    return ['ok' => $r->successful() && $track, 'tracking' => $track, 'message' => $r->body()];
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'tracking' => null, 'message' => $e->getMessage()];
        }

        return ['ok' => false, 'tracking' => null, 'message' => 'Unknown courier'];
    }
}
