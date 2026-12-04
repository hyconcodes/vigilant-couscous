<?php

namespace App\Enums;

enum CalloutTone: string
{
    case Tip = 'tip';
    case Note = 'note';
    case Warning = 'warning';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $tone) => $tone->value, self::cases());
    }
}
