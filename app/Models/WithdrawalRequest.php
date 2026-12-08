<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\WithdrawalStatus;
use App\Support\MoneyFormatter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'currency', 'amount_minor', 'status', 'reviewed_by', 'reviewed_at', 'payout_reference', 'note'])]
class WithdrawalRequest extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'amount_minor' => 'integer',
            'status' => WithdrawalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function formattedAmount(): string
    {
        return MoneyFormatter::format($this->amount_minor, $this->currency);
    }
}
