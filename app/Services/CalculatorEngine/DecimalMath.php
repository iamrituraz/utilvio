<?php

namespace App\Services\CalculatorEngine;

use InvalidArgumentException;

/**
 * Precision-safe decimal arithmetic wrapper for financial, tax, and FinOps tools.
 */
class DecimalMath
{
    public const DEFAULT_SCALE = 8;

    public static function normalize(int|float|string $value, int $scale = self::DEFAULT_SCALE): string
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Numeric value expected for decimal calculation.');
        }

        return bcadd((string) $value, '0', $scale);
    }

    public static function add(int|float|string $a, int|float|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        return bcadd(self::normalize($a, $scale), self::normalize($b, $scale), $scale);
    }

    public static function sub(int|float|string $a, int|float|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        return bcsub(self::normalize($a, $scale), self::normalize($b, $scale), $scale);
    }

    public static function mul(int|float|string $a, int|float|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        return bcmul(self::normalize($a, $scale), self::normalize($b, $scale), $scale);
    }

    public static function div(int|float|string $a, int|float|string $b, int $scale = self::DEFAULT_SCALE): string
    {
        $divisor = self::normalize($b, $scale);
        if (bccomp($divisor, '0', $scale) === 0) {
            throw new InvalidArgumentException('Division by zero is not allowed.');
        }

        return bcdiv(self::normalize($a, $scale), $divisor, $scale);
    }

    public static function pow(int|float|string $base, int $exponent, int $scale = self::DEFAULT_SCALE): string
    {
        if ($exponent < 0) {
            $positive = bcpow(self::normalize($base, $scale), (string) abs($exponent), $scale + 4);

            return self::div('1', $positive, $scale);
        }

        return bcpow(self::normalize($base, $scale), (string) $exponent, $scale);
    }

    public static function round(int|float|string $value, int $precision = 2): float
    {
        return round((float) self::normalize($value, max($precision + 4, self::DEFAULT_SCALE)), $precision);
    }

    public static function formatCurrency(int|float|string $value, string $currency = 'USD', int $decimals = 2): string
    {
        $symbols = [
            'USD' => '$',
            'INR' => '₹',
            'EUR' => '€',
            'GBP' => '£',
            'CAD' => 'C$',
            'AUD' => 'A$',
        ];

        $symbol = $symbols[strtoupper($currency)] ?? strtoupper($currency).' ';
        $num = (float) $value;
        $prefix = $num < 0 ? '-' : '';

        return $prefix.$symbol.number_format(abs($num), $decimals);
    }
}
