<?php

namespace App\Enums;

enum BuildStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function isPublished(): bool
    {
        return $this === self::Published;
    }
}
