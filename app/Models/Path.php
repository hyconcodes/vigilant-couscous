<?php

namespace App\Models;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Support\Assets\AssetUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['owner_id', 'title', 'slug', 'summary', 'goal', 'level', 'topic_id', 'cover_path', 'access', 'status', 'published_at', 'review_note', 'submitted_at', 'reviewed_at', 'reviewed_by'])]
class Path extends Model
{
    use HasFactory, SoftDeletes;

    public const ZERO_SLUG = 'zero-path';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => Level::class,
            'access' => AccessType::class,
            'status' => BuildStatus::class,
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function phases(): HasMany
    {
        return $this->hasMany(PathPhase::class)->orderBy('position');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', BuildStatus::Published->value);
    }

    public function isPublished(): bool
    {
        return $this->status === BuildStatus::Published;
    }

    public function isZeroPath(): bool
    {
        return $this->slug === self::ZERO_SLUG;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function isVisibleTo(?User $user): bool
    {
        if ($this->status === BuildStatus::Suspended) {
            return $user !== null && $user->isSuperadmin();
        }

        if ($this->isPublished()) {
            return true;
        }

        return $user !== null && ($this->isOwnedBy($user) || $user->isSuperadmin());
    }

    public function coverUrl(): ?string
    {
        return AssetUrl::url($this->cover_path);
    }

    public function totalMinutes(): int
    {
        return (int) $this->phases->flatMap->items
            ->sum(fn (PathItem $item): int => $item->itemable?->totalMinutes() ?? 0);
    }
}
