<?php

namespace Tests\Feature;

use App\Models\CashTransaction;
use App\Models\Contact;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Services\CashService;
use App\Services\ReportService;
use App\Services\ShopService;
use App\Support\Period;
use App\Support\Tenant;
use Database\Seeders\PlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Stock, due book and cashbox must always agree with the invoices. */
class MoneyFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        touch(storage_path('installed'));
        $this->seed(PlatformSeeder::class);
        $this->user = User::create(['name' => 'Owner', 'phone' => '01700000001', 'password' => 'secret12']);
        $this->shop = app(ShopService::class)->create($this->user, ['name' => 'Test Shop', 'slug' => 'test-shop']);
        Tenant::set($this->shop);
        $this->actingAs($this->user);
    }

    protected function product(float $stock = 50, float $pp = 60, float $sp = 70): Product
    {
        $this->post('/products', ['name' => 'চাল', 'unit' => 'কেজি', 'purchase_price' => $pp, 'sale_price' => $sp, 'opening_stock' => $stock, 'track_stock' => 1])->assertRedirect(route('products.index'));

        return Product::latest('id')->first();
    }

    protected function contact(string $type = 'customer', float $opening = 0): Contact
    {
        $this->post('/contacts', ['type' => $type, 'name' => 'X '.$type, 'phone' => '01811111111', 'opening_balance' => abs($opening),
            'opening_side' => $opening < 0 ? 'payable' : 'receivable'])->assertRedirect();

        return Contact::latest('id')->first();
    }

    protected function sale(array $body)
    {
        return $this->postJson('/invoices', $body + ['type' => 'sale']);
    }

    protected function cash(): float
    {
        return app(CashService::class)->balance();
    }

    public function test_cash_sale_updates_stock_cash_and_profit(): void
    {
        $p = $this->product(50, 60, 70);
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 3, 'discount' => 10]], 'discount_type' => 'percent', 'discount_value' => 10, 'payment_type' => 'cash', 'paid' => 500])
            ->assertOk()->assertJson(['total' => 180, 'due' => 0]);
        $this->assertEquals(47, (float) $p->fresh()->stock);
        $this->assertEquals(180, $this->cash());
        $inv = Invoice::first();
        $this->assertEquals(180, (float) $inv->cost_total);
        $this->assertEquals(0, $inv->profit()); // 180 sale − 3×60 cost
    }

    public function test_due_sale_requires_customer_and_updates_balance(): void
    {
        $p = $this->product();
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 1]], 'payment_type' => 'due'])->assertStatus(422);
        $c = $this->contact('customer', 500);
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 2]], 'payment_type' => 'partial', 'paid' => 40, 'contact_id' => $c->id])->assertOk()->assertJson(['due' => 100]);
        $this->assertEquals(600, (float) $c->fresh()->balance);
        $this->assertEquals(40, $this->cash());
    }

    public function test_cannot_sell_more_than_stock(): void
    {
        $p = $this->product(5);
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 6]], 'payment_type' => 'cash'])->assertStatus(422);
        $this->assertEquals(5, (float) $p->fresh()->stock);
        $this->assertEquals(0, Invoice::count());
    }

    public function test_purchase_on_due_creates_payable_and_updates_cost_price(): void
    {
        $p = $this->product(0, 60, 70);
        $s = $this->contact('supplier', -1000);
        $this->postJson('/invoices', ['type' => 'purchase', 'items' => [['product_id' => $p->id, 'qty' => 10, 'unit_price' => 55, 'new_sale_price' => 75]],
            'payment_type' => 'partial', 'paid' => 200, 'contact_id' => $s->id])->assertOk()->assertJson(['total' => 550, 'due' => 350]);
        $p->refresh();
        $this->assertEquals(10, (float) $p->stock);
        $this->assertEquals(55, (float) $p->purchase_price);
        $this->assertEquals(75, (float) $p->sale_price);
        $this->assertEquals(-1350, (float) $s->fresh()->balance);
        $this->assertEquals(-200, $this->cash());
    }

    public function test_editing_and_deleting_invoice_reverses_everything(): void
    {
        $p = $this->product(20);
        $c = $this->contact();
        $id = $this->sale(['items' => [['product_id' => $p->id, 'qty' => 5]], 'payment_type' => 'due', 'contact_id' => $c->id])->json('id');
        $this->assertEquals(15, (float) $p->fresh()->stock);
        $this->assertEquals(350, (float) $c->fresh()->balance);

        $this->putJson("/invoices/$id", ['items' => [['product_id' => $p->id, 'qty' => 2]], 'payment_type' => 'partial', 'paid' => 40, 'contact_id' => $c->id])->assertOk();
        $this->assertEquals(18, (float) $p->fresh()->stock);
        $this->assertEquals(100, (float) $c->fresh()->balance);
        $this->assertEquals(40, $this->cash());

        $this->delete("/invoices/$id")->assertRedirect();
        $this->assertEquals(20, (float) $p->fresh()->stock);
        $this->assertEquals(0, (float) $c->fresh()->balance);
        $this->assertEquals(0, $this->cash());

        $this->post("/recycle-bin/invoices/$id/restore")->assertRedirect();
        $this->assertEquals(18, (float) $p->fresh()->stock);
        $this->assertEquals(100, (float) $c->fresh()->balance);
        $this->assertEquals(40, $this->cash());
    }

    public function test_return_refunds_net_price_after_discounts(): void
    {
        $p = $this->product(10, 60, 70);
        $id = $this->sale(['items' => [['product_id' => $p->id, 'qty' => 3, 'discount' => 10]], 'discount_type' => 'percent', 'discount_value' => 10, 'payment_type' => 'cash'])->json('id');
        $item = Invoice::find($id)->items->first();
        $this->post("/invoices/$id/return", ['lines' => [$item->id => 1], 'refund' => 'cash'])->assertRedirect();
        $ret = Invoice::where('type', 'sale_return')->first();
        $this->assertEquals(60, (float) $ret->total);         // 200/3 × 0.9
        $this->assertEquals(8, (float) $p->fresh()->stock);
        $this->assertEquals(120, $this->cash());              // 180 − 60
        $this->assertEquals('partial_return', Invoice::find($id)->status);
    }

    public function test_due_book_received_and_gave(): void
    {
        $c = $this->contact('customer', 1000);
        $this->post('/due-book/entry', ['contact_id' => $c->id, 'action' => 'received', 'amount' => '৪০০'])->assertRedirect();
        $this->assertEquals(600, (float) $c->fresh()->balance);
        $this->assertEquals(400, $this->cash());
        $s = $this->contact('supplier', -800);
        $this->post('/due-book/entry', ['contact_id' => $s->id, 'action' => 'gave', 'amount' => 300])->assertRedirect();
        $this->assertEquals(-500, (float) $s->fresh()->balance);
        $this->assertEquals(100, $this->cash());
        $this->assertEquals(2, CashTransaction::count());
    }

    public function test_report_summary_balance_formula(): void
    {
        $p = $this->product(100, 60, 70);
        $c = $this->contact('customer', 0);
        $sup = $this->contact('supplier', -500);
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 2]], 'payment_type' => 'cash']);                       // +140 cash
        $this->sale(['items' => [['product_id' => $p->id, 'qty' => 1]], 'payment_type' => 'due', 'contact_id' => $c->id]); // 70 due
        $this->post('/due-book/entry', ['contact_id' => $c->id, 'action' => 'received', 'amount' => 50]);              // +50
        $this->post('/due-book/entry', ['contact_id' => $sup->id, 'action' => 'gave', 'amount' => 100]);               // −100
        $this->postJson('/invoices', ['type' => 'purchase', 'items' => [['product_id' => $p->id, 'qty' => 2, 'unit_price' => 60]], 'payment_type' => 'cash']); // −120
        $this->post('/expenses', ['amount' => 30, 'expense_date' => now()->toDateString()]);                         // −30
        $this->post('/incomes', ['amount' => 20, 'expense_date' => now()->toDateString()]);                          // +20
        [$from, $to] = Period::of('today');
        $s = app(ReportService::class)->summary($from, $to);
        $this->assertEquals(210, $s['sales']);
        $this->assertEquals(140, $s['cash_sales']);
        $this->assertEquals(50, $s['due_collected']);
        $this->assertEquals(120, $s['cash_purchases']);
        $this->assertEquals(100, $s['supplier_due_paid']);
        $this->assertEquals(-40, $s['balance']);            // 140 + 50 + 20 − 120 − 100 − 30
        $this->assertEquals($this->cash(), $s['balance']);  // equals the cashbox movement
        $this->assertEquals(30, $s['gross_profit']);        // 210 − 3×60
        $this->assertEquals(20, $s['net_profit']);          // 30 + 20 − 30
    }

    public function test_offline_sync_is_idempotent(): void
    {
        $p = $this->product(10);
        $body = ['items' => [['product_id' => $p->id, 'qty' => 1]], 'payment_type' => 'cash', 'client_uuid' => 'uuid-1', 'offline' => 1];
        $a = $this->sale($body)->json('id');
        $b = $this->sale($body)->json('id');
        $this->assertSame($a, $b);
        $this->assertEquals(9, (float) $p->fresh()->stock);
    }

    public function test_shops_are_isolated(): void
    {
        $this->product(10);
        $other = User::create(['name' => 'Other', 'phone' => '01700000002', 'password' => 'secret12']);
        $shop2 = app(ShopService::class)->create($other, ['name' => 'Other Shop', 'slug' => 'other']);
        Tenant::set($shop2);
        $this->actingAs($other)->get('/products')->assertOk()->assertDontSee('চাল');
        $pid = Product::withoutGlobalScopes()->where('shop_id', $this->shop->id)->value('id');
        $this->get("/products/$pid/edit")->assertNotFound();
    }
}
