<?php

namespace App\Enums;

enum Role: string
{
    case Learner = 'learner';
    case Mentor = 'mentor';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Learner => 'Learner',
            self::Mentor => 'Mentor',
            self::Superadmin => 'Superadmin',
        };
    }

    public function canPublish(): bool
    {
        return $this !== self::Learner;
    }

    public function requiresSecondFactor(): bool
    {
        return $this !== self::Learner;
    }

    public function isAdmin(): bool
    {
        return $this === self::Superadmin;
    }
}
