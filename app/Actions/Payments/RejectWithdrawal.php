<?php

namespace App\Actions\Payments;

use App\Enums\LedgerEntryStatus;
use App\Enums\WalletEntryType;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\WithdrawalRequest;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class RejectWithdrawal
{
    public function __construct(private readonly PushNotifier $push) {}

    public function handle(User $reviewer, WithdrawalRequest $withdrawal, ?string $note = null): WithdrawalRequest
    {
        if (! $withdrawal->status->isOpen()) {
            throw new InvalidArgumentException('This withdrawal can no longer be rejected.');
        }

        $withdrawal = DB::transaction(function () use ($reviewer, $withdrawal, $note): WithdrawalRequest {
            $withdrawal->forceFill([
                'status' => WithdrawalStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            $wallet = Wallet::query()->firstOrCreate([
                'user_id' => $withdrawal->user_id,
                'currency' => $withdrawal->currency,
            ]);

            WalletLedgerEntry::query()->create([
                'wallet_id' => $wallet->id,
                'type' => WalletEntryType::Adjustment,
                'amount_minor' => $withdrawal->amount_minor,
                'status' => LedgerEntryStatus::Available,
                'withdrawal_request_id' => $withdrawal->id,
                'reference' => 'withdrawal-rejected:'.$withdrawal->id,
                'note' => $note ?: 'Withdrawal rejected',
            ]);

            return $withdrawal->refresh();
        });

        $this->push->send(
            $withdrawal->user,
            'withdrawal_status',
            'Withdrawal returned',
            'Your withdrawal was rejected and the amount returned to your wallet.',
            route('studio.wallet'),
        );

        return $withdrawal;
    }
}
