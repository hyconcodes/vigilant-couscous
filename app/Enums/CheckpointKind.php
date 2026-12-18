<?php

namespace App\Enums;

enum CheckpointKind: string
{
    case Reflect = 'reflect';
    case ShortAnswer = 'short_answer';
    case Link = 'link';
    case Confirm = 'confirm';
    case Screenshot = 'screenshot';

    public function label(): string
    {
        return match ($this) {
            self::Reflect => 'Reflection',
            self::ShortAnswer => 'Short answer',
            self::Link => 'Link',
            self::Confirm => 'I did this',
            self::Screenshot => 'Screenshot',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $kind) => $kind->value, self::cases());
    }
}
