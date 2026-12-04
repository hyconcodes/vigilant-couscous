<?php

namespace App\Support;

use App\Enums\Currency;
use InvalidArgumentException;

final class MoneyFormatter
{
    public static function format(int $amountMinor, Currency|string $currency): string
    {
        $currency = self::currency($currency);
        $sign = $amountMinor < 0 ? '-' : '';
        $absolute = abs($amountMinor);

        $major = intdiv($absolute, $currency->minorUnits());
        $minor = $absolute % $currency->minorUnits();

        $formatted = number_format($major);

        if ($currency === Currency::Usd) {
            $formatted .= '.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
        } elseif ($minor !== 0) {
            $formatted .= '.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
        }

        return $sign.$currency->symbol().$formatted;
    }

    /**
     * Render integer minor units as an input-friendly major-unit string.
     */
    public static function toMajor(int $amountMinor, Currency|string $currency): string
    {
        $currency = self::currency($currency);
        $sign = $amountMinor < 0 ? '-' : '';
        $absolute = abs($amountMinor);

        $major = intdiv($absolute, $currency->minorUnits());
        $minor = $absolute % $currency->minorUnits();

        if ($currency === Currency::Usd || $minor !== 0) {
            return $sign.$major.'.'.str_pad((string) $minor, 2, '0', STR_PAD_LEFT);
        }

        return $sign.(string) $major;
    }

    /**
     * Convert a human-entered major-unit amount (e.g. "1,250.50") to integer minor units.
     * Uses string math only; never floats.
     */
    public static function toMinor(string $amount, Currency|string $currency): int
    {
        $currency = self::currency($currency);

        $normalized = trim($amount);
        $normalized = str_replace([$currency->symbol(), ',', ' '], '', $normalized);

        if (! preg_match('/^-?\d+(?:\.\d{1,2})?$/', $normalized)) {
            throw new InvalidArgumentException('Enter a valid amount with at most two decimal places.');
        }

        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '-');

        [$major, $minor] = array_pad(explode('.', $normalized, 2), 2, '0');
        $minor = str_pad($minor, 2, '0');

        $amountMinor = ((int) $major * $currency->minorUnits()) + (int) $minor;

        return $negative ? -$amountMinor : $amountMinor;
    }

    public static function currency(Currency|string $currency): Currency
    {
        return $currency instanceof Currency
            ? $currency
            : Currency::from(strtoupper($currency));
    }
}
