<?php

namespace App\Actions\Payments;

use App\Enums\Currency;
use App\Enums\LedgerEntryStatus;
use App\Enums\WalletEntryType;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\WithdrawalRequest;
use App\Services\Payments\PaymentSettings;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RequestWithdrawal
{
    public function __construct(private readonly PaymentSettings $settings) {}

    public function handle(User $user, Currency $currency, int $amountMinor): WithdrawalRequest
    {
        if (! $user->role->canPublish()) {
            throw ValidationException::withMessages([
                'amount' => 'Only mentors can request withdrawals.',
            ]);
        }

        $minimum = $this->settings->minWithdrawal($currency);

        if ($minimum === null) {
            throw ValidationException::withMessages([
                'amount' => 'Withdrawals are not open yet. An admin must set the minimum first.',
            ]);
        }

        if ($amountMinor <= 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount to withdraw.']);
        }

        if ($amountMinor < $minimum) {
            throw ValidationException::withMessages([
                'amount' => 'The minimum withdrawal is '.MoneyFormatter::format($minimum, $currency).'.',
            ]);
        }

        if (! $user->payoutAccount()->exists()) {
            throw ValidationException::withMessages([
                'amount' => 'Add your payout account before requesting a withdrawal.',
            ]);
        }

        $wallet = Wallet::query()->firstOrCreate([
            'user_id' => $user->id,
            'currency' => $currency,
        ]);

        if ($amountMinor > $wallet->availableMinor()) {
            throw ValidationException::withMessages([
                'amount' => 'You can withdraw at most '.MoneyFormatter::format($wallet->availableMinor(), $currency).'.',
            ]);
        }

        return DB::transaction(function () use ($user, $currency, $amountMinor, $wallet): WithdrawalRequest {
            $request = WithdrawalRequest::query()->create([
                'user_id' => $user->id,
                'currency' => $currency,
                'amount_minor' => $amountMinor,
                'status' => WithdrawalStatus::Pending,
            ]);

            WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => WalletEntryType::WithdrawalDebit,
                'amount_minor' => -$amountMinor,
                'status' => LedgerEntryStatus::Available,
                'withdrawal_request_id' => $request->id,
                'reference' => 'withdrawal:'.$request->id,
            ]);

            return $request;
        });
    }
}
