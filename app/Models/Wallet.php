<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\LedgerEntryStatus;
use App\Support\MoneyFormatter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'currency'])]
class Wallet extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WalletLedgerEntry::class);
    }

    public function pendingMinor(): int
    {
        return (int) $this->entries()
            ->where('status', LedgerEntryStatus::Pending->value)
            ->sum('amount_minor');
    }

    public function availableMinor(): int
    {
        return (int) $this->entries()
            ->where('status', LedgerEntryStatus::Available->value)
            ->sum('amount_minor');
    }

    public function formattedAvailable(): string
    {
        return MoneyFormatter::format($this->availableMinor(), $this->currency);
    }

    public function formattedPending(): string
    {
        return MoneyFormatter::format($this->pendingMinor(), $this->currency);
    }
}
