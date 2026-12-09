<?php

namespace App\Models;

use App\Enums\ShowcaseStatus;
use App\Enums\Visibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable(['user_id', 'build_id', 'slug', 'title', 'summary_final', 'summary_ai', 'skills', 'challenges', 'evidence_links', 'screenshots', 'visibility', 'status', 'ai_generation_id', 'published_at'])]
class Showcase extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'evidence_links' => 'array',
            'screenshots' => 'array',
            'visibility' => Visibility::class,
            'status' => ShowcaseStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function build(): BelongsTo
    {
        return $this->belongsTo(Build::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', ShowcaseStatus::Published->value);
    }

    public function scopePubliclyListed(Builder $query): void
    {
        $query->published()->where('visibility', Visibility::Public->value);
    }

    public function isPublished(): bool
    {
        return $this->status === ShowcaseStatus::Published;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function isVisibleTo(?User $user): bool
    {
        if ($user && ($this->isOwnedBy($user) || $user->isSuperadmin())) {
            return true;
        }

        if (! $this->isPublished()) {
            return false;
        }

        return in_array($this->visibility, [Visibility::Public, Visibility::Unlisted], true);
    }

    public function isPubliclyListed(): bool
    {
        return $this->isPublished() && $this->visibility === Visibility::Public;
    }
}
