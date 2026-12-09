<?php

namespace App\Enums;

enum Level: string
{
    case Beginner = 'beginner';
    case Intermediate = 'intermediate';
    case Advanced = 'advanced';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function quizLabel(): string
    {
        return match ($this) {
            self::Beginner => 'Never coded',
            self::Intermediate => 'Dabbled a little',
            self::Advanced => 'Some experience',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $level) => $level->value, self::cases());
    }
}
