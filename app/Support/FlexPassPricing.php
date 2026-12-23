<?php

namespace App\Support;

use App\Enums\Currency;
use App\Models\Plan;
use InvalidArgumentException;
use RuntimeException;

/**
 * Flex Pass pricing derives from the current Day Pass 24-hour price.
 * A Flex Pass is sold in whole 24-hour blocks up to the admin-set maximum.
 */
final class FlexPassPricing
{
    public const BLOCK_HOURS = 24;

    public function __construct(private readonly PlatformSettings $settings) {}

    public function maxHours(): int
    {
        return $this->settings->flexPassMaxHours();
    }

    public function dayRate(Currency $currency = Currency::Ngn): ?int
    {
        $plan = Plan::query()->where('slug', Plan::DAY_PASS_SLUG)->first();
        $amount = $plan?->priceFor($currency);

        return $amount !== null && $amount > 0 ? $amount : null;
    }

    public function isValidHours(int $hours): bool
    {
        return $hours >= self::BLOCK_HOURS
            && $hours <= $this->maxHours()
            && $hours % self::BLOCK_HOURS === 0;
    }

    public function priceForHours(int $hours, Currency $currency = Currency::Ngn): int
    {
        if (! $this->isValidHours($hours)) {
            throw new InvalidArgumentException('Flex Pass hours must be 24-hour blocks within the allowed range.');
        }

        $rate = $this->dayRate($currency);

        if ($rate === null) {
            throw new RuntimeException('The Flex Pass has no Day Pass rate to derive its price from.');
        }

        return intdiv($hours, self::BLOCK_HOURS) * $rate;
    }
}
