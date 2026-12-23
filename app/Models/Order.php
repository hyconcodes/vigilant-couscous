<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\OrderStatus;
use App\Support\MoneyFormatter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'plan_id', 'duration_hours', 'currency', 'total_minor', 'amount_minor', 'status', 'gateway', 'gateway_reference', 'gateway_checkout_url', 'failure_reason', 'paid_at', 'expires_at'])]
class Order extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'duration_hours' => 'integer',
            'total_minor' => 'integer',
            'amount_minor' => 'integer',
            'status' => OrderStatus::class,
            'paid_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === OrderStatus::Paid;
    }

    public function formattedTotal(): string
    {
        return MoneyFormatter::format($this->amount_minor ?? $this->total_minor, $this->currency);
    }

    public function durationHours(): int
    {
        return max(1, (int) ($this->duration_hours ?? $this->plan?->duration_hours ?? 24));
    }

    public function durationLabel(): string
    {
        return Plan::labelForHours($this->durationHours());
    }

    public function pass(): HasOne
    {
        return $this->hasOne(Pass::class);
    }
}
