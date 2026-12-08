<?php

namespace App\Enums;

enum EntitlementSource: string
{
    case Purchase = 'purchase';
    case FreeClaim = 'free_claim';
    case AdminGrant = 'admin_grant';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Purchase',
            self::FreeClaim => 'Free claim',
            self::AdminGrant => 'Admin grant',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $source) => $source->value, self::cases());
    }
}
