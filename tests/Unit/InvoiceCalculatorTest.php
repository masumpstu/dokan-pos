<?php

namespace Tests\Unit;

use App\Services\InvoiceCalculator as C;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{
    public function test_line_totals_with_item_discount(): void
    {
        $r = C::calculate([['qty' => 3, 'unit_price' => 70, 'discount' => 10]]);
        $this->assertSame(200.0, $r['lines'][0]['total']);
        $this->assertSame(200.0, $r['subtotal']);
        $this->assertSame(10.0, $r['item_discount']);
        $this->assertSame(200.0, $r['total']);
    }

    public function test_item_discount_cannot_exceed_line_gross(): void
    {
        $r = C::calculate([['qty' => 1, 'unit_price' => 50, 'discount' => 80]]);
        $this->assertSame(0.0, $r['lines'][0]['total']);
        $this->assertSame(0.0, $r['total']);
    }

    public function test_percent_discount_vat_and_shipping(): void
    {
        $r = C::calculate([['qty' => 2, 'unit_price' => 100], ['qty' => 1, 'unit_price' => 50.5]],
            ['discount_type' => 'percent', 'discount_value' => 10, 'vat_percent' => 5, 'shipping' => 60]);
        $this->assertSame(250.5, $r['subtotal']);
        $this->assertSame(25.05, $r['discount']);
        $this->assertSame(11.27, $r['vat']);          // (250.50 - 25.05) × 5% = 11.2725
        $this->assertSame(296.72, $r['total']);      // 250.50 - 25.05 + 11.27 + 60
    }

    public function test_amount_discount_is_capped_at_subtotal(): void
    {
        $r = C::calculate([['qty' => 1, 'unit_price' => 100]], ['discount_value' => 500]);
        $this->assertSame(100.0, $r['discount']);
        $this->assertSame(0.0, $r['total']);
    }

    public function test_item_vat_is_added(): void
    {
        $r = C::calculate([['qty' => 2, 'unit_price' => 100, 'vat_percent' => 15]]);
        $this->assertSame(30.0, $r['vat']);
        $this->assertSame(230.0, $r['total']);
    }

    public function test_cash_payment_change_and_full_paid(): void
    {
        $r = C::calculate([['qty' => 1, 'unit_price' => 180]], ['payment_type' => 'cash', 'paid' => 500]);
        $this->assertSame(180.0, $r['paid']);
        $this->assertSame(0.0, $r['due']);
        $this->assertSame(320.0, $r['change']);
    }

    public function test_due_and_partial_payments(): void
    {
        $due = C::calculate([['qty' => 2, 'unit_price' => 245]], ['payment_type' => 'due', 'paid' => 999]);
        $this->assertSame(0.0, $due['paid']);
        $this->assertSame(490.0, $due['due']);

        $part = C::calculate([['qty' => 2, 'unit_price' => 245]], ['payment_type' => 'partial', 'paid' => 200]);
        $this->assertSame(200.0, $part['paid']);
        $this->assertSame(290.0, $part['due']);
        $this->assertSame(0.0, $part['change']);

        $over = C::calculate([['qty' => 1, 'unit_price' => 100]], ['payment_type' => 'partial', 'paid' => 150]);
        $this->assertSame(100.0, $over['paid']);
        $this->assertSame(0.0, $over['due']);
    }

    public function test_mobile_banking_is_full_payment(): void
    {
        $r = C::calculate([['qty' => 1, 'unit_price' => 99.99]], ['payment_type' => 'bkash']);
        $this->assertSame(99.99, $r['paid']);
        $this->assertSame(0.0, $r['due']);
    }

    public function test_quick_sale_amount_only(): void
    {
        $r = C::calculate([], ['amount' => 500, 'payment_type' => 'partial', 'paid' => 300]);
        $this->assertSame(500.0, $r['total']);
        $this->assertSame(200.0, $r['due']);
    }

    public function test_floating_point_rounding(): void
    {
        $r = C::calculate([['qty' => 3, 'unit_price' => 0.1], ['qty' => 1, 'unit_price' => 0.2]]);
        $this->assertSame(0.5, $r['total']);
        $r = C::calculate([['qty' => 1.5, 'unit_price' => 33.33]]);
        $this->assertSame(50.0, $r['total']); // 49.995 → 50.00
    }

    public function test_profit(): void
    {
        $this->assertSame(54.0, C::profit(300, 6, 60, 180));
    }
}
