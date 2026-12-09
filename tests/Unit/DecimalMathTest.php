<?php

namespace Tests\Unit;

use App\Services\CalculatorEngine\DecimalMath;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class DecimalMathTest extends TestCase
{
    public function test_precision_decimal_arithmetic(): void
    {
        $this->assertSame('0.30000000', DecimalMath::add('0.1', '0.2'));
        $this->assertSame('0.10000000', DecimalMath::sub('0.3', '0.2'));
        $this->assertSame('19.99000000', DecimalMath::mul('1.999', '10'));
        $this->assertSame('3.33333333', DecimalMath::div('10', '3'));
        $this->assertSame(12.35, DecimalMath::round('12.3456', 2));
    }

    public function test_division_by_zero_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DecimalMath::div('100', '0');
    }

    public function test_currency_formatting_handles_positive_zero_and_negative(): void
    {
        $this->assertSame('$1,250.50', DecimalMath::formatCurrency('1250.5', 'USD'));
        $this->assertSame('₹0.00', DecimalMath::formatCurrency(0, 'INR'));
        $this->assertSame('-$42.10', DecimalMath::formatCurrency(-42.1, 'USD'));
    }
}
