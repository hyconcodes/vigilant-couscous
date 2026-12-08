<?php

namespace App\Services\Payments;

use App\Enums\Currency;
use App\Enums\SettingKey;
use App\Models\Setting;

final class PaymentSettings
{
    public const DEFAULT_COMMISSION_BPS = 1500;

    public const DEFAULT_HOLD_DAYS = 0;

    public function commissionBps(): int
    {
        $value = Setting::get(SettingKey::CommissionBps);

        return is_numeric($value) ? (int) $value : self::DEFAULT_COMMISSION_BPS;
    }

    public function holdDays(): int
    {
        $value = Setting::get(SettingKey::HoldDays);

        return is_numeric($value) ? max(0, (int) $value) : self::DEFAULT_HOLD_DAYS;
    }

    public function minWithdrawal(Currency $currency): ?int
    {
        $key = match ($currency) {
            Currency::Ngn => SettingKey::MinWithdrawalNgn,
            Currency::Usd => SettingKey::MinWithdrawalUsd,
        };

        $value = Setting::get($key);

        return is_numeric($value) ? (int) $value : null;
    }

    public function hasMinimumWithdrawal(): bool
    {
        return $this->minWithdrawal(Currency::Ngn) !== null
            || $this->minWithdrawal(Currency::Usd) !== null;
    }
}
