<?php

namespace Database\Factories;

use App\Enums\LedgerEntryStatus;
use App\Enums\WalletEntryType;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletLedgerEntry>
 */
class WalletLedgerEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => WalletEntryType::SaleCredit,
            'amount_minor' => 100000,
            'status' => LedgerEntryStatus::Pending,
            'available_at' => now(),
        ];
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => LedgerEntryStatus::Available,
        ]);
    }
}
