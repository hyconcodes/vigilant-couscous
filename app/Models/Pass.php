<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'plan_id', 'duration_hours', 'order_id', 'source', 'starts_at', 'ends_at', 'revoked_at'])]
class Pass extends Model
{
    use HasFactory;

    public const SOURCE_PURCHASE = 'purchase';

    public const SOURCE_ADMIN_GRANT = 'admin_grant';

    public const SOURCE_PROMO = 'promo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeActive(Builder $query): void
    {
        $now = now();

        $query->whereNull('revoked_at')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>', $now);
    }

    public function scopeQueued(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where('starts_at', '>', now());
    }

    public function scopeNotRevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->starts_at !== null
            && $this->starts_at->isPast()
            && $this->ends_at !== null
            && $this->ends_at->isFuture();
    }

    public function isQueued(): bool
    {
        return $this->revoked_at === null
            && $this->starts_at !== null
            && $this->starts_at->isFuture();
    }

    public function durationHours(): int
    {
        return max(1, (int) ($this->duration_hours ?? $this->plan?->duration_hours ?? 24));
    }

    public function durationLabel(): string
    {
        return Plan::labelForHours($this->durationHours());
    }
}
