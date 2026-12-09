<?php

namespace App\Enums;

enum ActivityType: string
{
    case BuildCompleted = 'build_completed';
    case ShowcasePublished = 'showcase_published';

    public function label(): string
    {
        return match ($this) {
            self::BuildCompleted => 'Finished a Build',
            self::ShowcasePublished => 'Published a Showcase',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type) => $type->value, self::cases());
    }
}
