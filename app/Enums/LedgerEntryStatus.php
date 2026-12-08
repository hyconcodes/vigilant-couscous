<?php

namespace App\Enums;

enum LedgerEntryStatus: string
{
    case Pending = 'pending';
    case Available = 'available';
    case Settled = 'settled';
    case Reversed = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Available => 'Available',
            self::Settled => 'Settled',
            self::Reversed => 'Reversed',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
