<?php

namespace App\Support;

class DecimalNumber
{
    private const int CALCULATION_SCALE = 16;

    public static function extractJsonNumber(string $json, string $key): ?string
    {
        $pattern = '/"'.preg_quote($key, '/').'"\\s*:\\s*(-?(?:0|[1-9]\\d*)(?:\\.\\d+)?(?:[eE][+-]?\\d+)?)/';

        if (preg_match($pattern, $json, $matches) !== 1 || strlen($matches[1]) > 64) {
            return null;
        }

        return self::normalize($matches[1]);
    }

    public static function isPositive(string $number): bool
    {
        $fraction = explode('.', $number, 2)[1] ?? '';

        return bccomp($number, '0', max(16, strlen($fraction))) > 0;
    }

    public static function normalize(string $number): ?string
    {
        if (preg_match('/^(-?)(\\d+)(?:\\.(\\d+))?(?:[eE]([+-]?\\d+))?$/', $number, $parts) !== 1) {
            return null;
        }

        $exponent = isset($parts[4]) ? (int) $parts[4] : 0;
        if (abs($exponent) > 40) {
            return null;
        }

        $integer = $parts[2];
        $fraction = $parts[3] ?? '';
        $digits = $integer.$fraction;
        $decimalPosition = strlen($integer) + $exponent;

        if ($decimalPosition <= 0) {
            $integer = '0';
            $fraction = str_repeat('0', abs($decimalPosition)).$digits;
        } elseif ($decimalPosition >= strlen($digits)) {
            $integer = $digits.str_repeat('0', $decimalPosition - strlen($digits));
            $fraction = '';
        } else {
            $integer = substr($digits, 0, $decimalPosition);
            $fraction = substr($digits, $decimalPosition);
        }

        $integer = ltrim($integer, '0') ?: '0';
        $fraction = rtrim($fraction, '0');
        $sign = $parts[1] === '-' && ($integer !== '0' || $fraction !== '') ? '-' : '';

        return $sign.$integer.($fraction === '' ? '' : '.'.$fraction);
    }

    public static function multiplyAndRound(string $left, string $right): ?string
    {
        $left = self::normalize($left);
        $right = self::normalize($right);

        if ($left === null || $right === null) {
            return null;
        }

        $product = bcmul($left, $right, self::CALCULATION_SCALE);
        $rounded = bcadd($product, '0.00005', self::CALCULATION_SCALE);

        return bcadd($rounded, '0', 4);
    }

    public static function formatWithThousands(string $number): ?string
    {
        $number = self::normalize($number);

        if ($number === null) {
            return null;
        }

        [$integer, $fraction] = array_pad(explode('.', $number, 2), 2, '');
        $integer = preg_replace('/\\B(?=(\\d{3})+(?!\\d))/', ',', $integer) ?? $integer;

        return $fraction === '' ? $integer : $integer.'.'.$fraction;
    }
}
