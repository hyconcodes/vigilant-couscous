<?php

namespace App\Enums;

enum WalletEntryType: string
{
    case SaleCredit = 'sale_credit';
    case Release = 'release';
    case WithdrawalDebit = 'withdrawal_debit';
    case RefundDebit = 'refund_debit';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::SaleCredit => 'Sale credit',
            self::Release => 'Released earnings',
            self::WithdrawalDebit => 'Withdrawal',
            self::RefundDebit => 'Refund',
            self::Adjustment => 'Adjustment',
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
