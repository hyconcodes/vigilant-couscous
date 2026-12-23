<?php

namespace App\Enums;

enum BuildStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Declined = 'declined';
    case Unpublished = 'unpublished';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pending review',
            self::Declined => 'Declined',
            default => ucfirst($this->value),
        };
    }

    public function isPublished(): bool
    {
        return $this === self::Published;
    }
}
