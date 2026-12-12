<?php

namespace Tests\Feature;

use App\Models\GatewayPayment;
use App\Models\Topup;
use App\Models\User;
use App\Payments\GatewayManager;
use App\Services\ShopService;
use App\Support\Settings;
use App\Support\Tenant;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        touch(storage_path('installed'));
        $this->seed(PlatformSeeder::class);
        Settings::set(['payment_gateway' => 'paygate', 'paygate_url' => 'https://pay.test', 'paygate_secret' => 'sk_x', 'paygate_webhook_secret' => 'whsec']);
        $u = User::create(['name' => 'O', 'phone' => '01700000009', 'password' => 'secret12']);
        $shop = app(ShopService::class)->create($u, ['name' => 'S', 'slug' => 's']);
        Tenant::set($shop);
        $this->actingAs($u);
    }

    public function test_paygate_payment_is_verified_and_fulfils_sms_topup(): void
    {
        Http::fake([
            'pay.test/api/v1/payments' => Http::response(['data' => ['id' => 'p1', 'status' => 'pending', 'checkout_url' => 'https://pay.test/pay/p1']], 201),
            'pay.test/api/v1/payments/p1' => Http::response(['data' => ['id' => 'p1', 'status' => 'paid', 'amount' => 35]]),
        ]);
        $t = Topup::create(['type' => 'sms', 'sms_count' => 100, 'amount' => 35, 'status' => 'pending']);
        $before = Tenant::shop()->fresh()->sms_balance;
        $p = app(GatewayManager::class)->start($t);
        $this->assertSame('https://pay.test/pay/p1', $p->checkout_url);
        $this->get('/payment/return/'.$p->reference)->assertRedirect();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame($before + 100, Tenant::shop()->fresh()->sms_balance);
        $this->assertSame('approved', $t->fresh()->status);
        // a second verification never adds the balance twice
        app(GatewayManager::class)->verify($p->fresh());
        $this->assertSame($before + 100, Tenant::shop()->fresh()->sms_balance);
    }

    public function test_amount_mismatch_is_not_marked_paid(): void
    {
        Http::fake([
            'pay.test/api/v1/payments' => Http::response(['data' => ['id' => 'p2', 'checkout_url' => 'https://pay.test/pay/p2']], 201),
            'pay.test/api/v1/payments/p2' => Http::response(['data' => ['id' => 'p2', 'status' => 'paid', 'amount' => 1]]),
        ]);
        $t = Topup::create(['type' => 'sms', 'sms_count' => 100, 'amount' => 35, 'status' => 'pending']);
        $p = app(GatewayManager::class)->start($t);
        app(GatewayManager::class)->verify($p);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_webhook_signature_is_checked(): void
    {
        Http::fake([
            'pay.test/api/v1/payments' => Http::response(['data' => ['id' => 'p3', 'checkout_url' => 'https://pay.test/pay/p3']], 201),
            'pay.test/api/v1/payments/p3' => Http::response(['data' => ['id' => 'p3', 'status' => 'paid', 'amount' => 35]]),
        ]);
        $t = Topup::create(['type' => 'sms', 'sms_count' => 100, 'amount' => 35, 'status' => 'pending']);
        $p = app(GatewayManager::class)->start($t);
        $body = json_encode(['event' => 'payment.paid', 'data' => ['id' => 'p3', 'reference' => $p->reference]]);
        $this->call('POST', '/payment/webhook/'.$p->reference, [], [], [], ['HTTP_X_PAYGATE_SIGNATURE' => 't='.time().',v1=bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);
        $this->assertSame('pending', GatewayPayment::find($p->id)->status);
        $ts = time();
        $sig = 't='.$ts.',v1='.hash_hmac('sha256', $ts.'.'.$body, 'whsec');
        $this->call('POST', '/payment/webhook/'.$p->reference, [], [], [], ['HTTP_X_PAYGATE_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame('paid', GatewayPayment::find($p->id)->status);
    }
}
