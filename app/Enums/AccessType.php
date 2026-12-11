<?php

namespace App\Enums;

enum AccessType: string
{
    case Free = 'free';
    case Pass = 'pass';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $access) => $access->value, self::cases());
    }
}
