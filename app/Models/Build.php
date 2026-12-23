<?php

namespace App\Models;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Enums\StepProgressStatus;
use App\Enums\Visibility;
use App\Services\Access\AccessGate;
use App\Support\Assets\AssetUrl;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'owner_id', 'origin', 'title', 'slug', 'summary', 'level', 'topic_id',
    'cover_path', 'access', 'status', 'visibility', 'ai_assisted', 'published_at',
    'review_note', 'submitted_at', 'reviewed_at', 'reviewed_by',
])]
class Build extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => BuildOrigin::class,
            'level' => Level::class,
            'access' => AccessType::class,
            'status' => BuildStatus::class,
            'visibility' => Visibility::class,
            'ai_assisted' => 'boolean',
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

    public function steps(): HasMany
    {
        return $this->hasMany(Step::class)->orderBy('position');
    }

    public function courseItems(): HasMany
    {
        return $this->hasMany(CourseItem::class);
    }

    public function showcases(): HasMany
    {
        return $this->hasMany(Showcase::class);
    }

    public function enrollments(): MorphMany
    {
        return $this->morphMany(Enrollment::class, 'enrollable');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', BuildStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === BuildStatus::Published;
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

        if ($this->visibility === Visibility::Private) {
            return $user !== null && ($this->isOwnedBy($user) || $user->isSuperadmin());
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
        return (int) $this->steps->sum('est_minutes');
    }

    public function isFree(): bool
    {
        return $this->access === AccessType::Free;
    }

    public function isPassOnly(): bool
    {
        return $this->access === AccessType::Pass;
    }

    /**
     * @return Collection<int, Step>
     */
    public function accessibleStepsFor(?User $user): Collection
    {
        if (! $user) {
            return $this->isFree()
                ? $this->steps->values()
                : $this->guestPreviewSteps();
        }

        if ($user->canAccessContent($this)) {
            return $this->steps->values();
        }

        $ids = app(AccessGate::class)->freePreviewIds($this);

        return $this->steps
            ->filter(fn (Step $step): bool => in_array((int) $step->id, $ids, true))
            ->values();
    }

    /**
     * @return Collection<int, Step>
     */
    public function guestPreviewSteps(): Collection
    {
        if ($this->isFree()) {
            return $this->steps->values();
        }

        $ids = app(AccessGate::class)->freePreviewIds($this);

        return $this->steps
            ->filter(fn (Step $step): bool => in_array((int) $step->id, $ids, true))
            ->values();
    }

    /**
     * @return list<int>
     */
    public function completedStepIdsFor(User $user): array
    {
        return StepProgress::query()
            ->where('user_id', $user->id)
            ->where('status', StepProgressStatus::Completed->value)
            ->whereIn('step_id', $this->steps->pluck('id'))
            ->pluck('step_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function isCompletedBy(User $user): bool
    {
        $steps = $this->steps()->get();

        return $steps->isNotEmpty()
            && count($this->completedStepIdsFor($user)) >= $steps->count();
    }

    public function nextIncompleteStepFor(User $user): ?Step
    {
        $completed = $this->completedStepIdsFor($user);

        return $this->accessibleStepsFor($user)
            ->first(fn (Step $step): bool => ! in_array($step->id, $completed, true));
    }
}
