<?php

namespace App\Actions\Payments;

use App\Enums\LedgerEntryStatus;
use App\Enums\WalletEntryType;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use Illuminate\Support\Facades\DB;

final class ReleaseWalletEarnings
{
    public function handle(?Wallet $wallet = null): int
    {
        return DB::transaction(function () use ($wallet): int {
            $entries = WalletLedgerEntry::query()
                ->where('type', WalletEntryType::SaleCredit->value)
                ->where('status', LedgerEntryStatus::Pending->value)
                ->whereNotNull('available_at')
                ->where('available_at', '<=', now())
                ->when($wallet, fn ($query) => $query->where('wallet_id', $wallet->id))
                ->lockForUpdate()
                ->get();

            foreach ($entries as $entry) {
                $entry->forceFill(['status' => LedgerEntryStatus::Settled])->save();

                WalletLedgerEntry::query()->create([
                    'wallet_id' => $entry->wallet_id,
                    'type' => WalletEntryType::Release,
                    'amount_minor' => $entry->amount_minor,
                    'status' => LedgerEntryStatus::Available,
                    'order_item_id' => $entry->order_item_id,
                    'reference' => $entry->reference,
                    'note' => 'Released earnings',
                ]);
            }

            return $entries->count();
        });
    }
}
