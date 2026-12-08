<?php

namespace App\Enums;

enum PublisherGuideResponse: string
{
    case Agreed = 'agreed';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::Agreed => 'Agreed',
            self::Declined => 'Declined',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $response) => $response->value, self::cases());
    }
}
