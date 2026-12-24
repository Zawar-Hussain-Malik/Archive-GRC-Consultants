<?php

namespace App\Services\Compliance\Metrics;

use Illuminate\Validation\ValidationException;

class MetricValue
{
    public static function canonical(string $value, string $field = 'value'): string
    {
        if (! preg_match('/^-?(?:0|[1-9][0-9]{0,8})(?:\.[0-9]{1,6})?$/D', $value)) {
            throw ValidationException::withMessages([$field => 'Enter a plain signed decimal with up to 9 whole and 6 fractional digits.']);
        }
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');
        $result = $whole.'.'.str_pad($fraction, 6, '0');

        return $negative && $result !== '0.000000' ? '-'.$result : $result;
    }

    public static function scaled(string $value): int
    {
        $value = self::canonical($value);
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = explode('.', ltrim($value, '-'));
        $integer = (int) $whole * 1000000 + (int) $fraction;

        return $negative ? -$integer : $integer;
    }

    public static function compare(string $value, array $definition): bool
    {
        $value = self::scaled($value);
        $low = self::scaled($definition['target_low']);

        return match ($definition['comparator']) {
            'at_least' => $value >= $low,
            'at_most' => $value <= $low,
            'between' => $value >= $low && $value <= self::scaled($definition['target_high']),
            default => throw new \InvalidArgumentException('Unsupported objective comparator.'),
        };
    }
}
