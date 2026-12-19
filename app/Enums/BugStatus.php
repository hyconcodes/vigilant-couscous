<?php

namespace App\Enums;

enum BugStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::Dismissed => 'Dismissed',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'paid',
            self::InProgress => 'ai',
            self::Resolved => 'free',
            self::Dismissed => 'locked',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Resolved, self::Dismissed], true);
    }
}
