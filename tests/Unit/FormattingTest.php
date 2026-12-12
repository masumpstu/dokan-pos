<?php

namespace Tests\Unit;

use App\Support\BanglaDate;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class FormattingTest extends TestCase
{
    public function test_lakh_grouping(): void
    {
        $this->assertSame('0.00', lakh_format(0));
        $this->assertSame('999.00', lakh_format(999));
        $this->assertSame('1,000.00', lakh_format(1000));
        $this->assertSame('1,00,000.00', lakh_format(100000));
        $this->assertSame('12,34,567.50', lakh_format(1234567.5));
        $this->assertSame('-1,23,45,678.90', lakh_format(-12345678.9));
        $this->assertSame('1,235', lakh_format(1234.6, 0));
    }

    public function test_bangla_digits_and_input_conversion(): void
    {
        $this->assertSame('১২৩৪৫.৬৭', BanglaDate::digits('12345.67'));
        $this->assertSame('12345.67', toEn('১২,৩৪৫.৬৭'));
    }

    public function test_bangla_calendar(): void
    {
        $b = BanglaDate::bangla(Carbon::create(2026, 4, 14));
        $this->assertSame(['day' => 1, 'month' => 'বৈশাখ', 'year' => 1433], $b);
        $b = BanglaDate::bangla(Carbon::create(2026, 12, 16));
        $this->assertSame('পৌষ', $b['month']);
        $this->assertSame(1, $b['day']);
    }
}
