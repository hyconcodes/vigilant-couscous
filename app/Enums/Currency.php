<?php

namespace App\Enums;

enum Currency: string
{
    case Ngn = 'NGN';
    case Usd = 'USD';

    public function label(): string
    {
        return match ($this) {
            self::Ngn => 'Nigerian Naira',
            self::Usd => 'US Dollar',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::Ngn => '₦',
            self::Usd => '$',
        };
    }

    /**
     * Number of minor units in one major unit (kobo/cents).
     */
    public function minorUnits(): int
    {
        return 100;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $currency) => $currency->value, self::cases());
    }
}
