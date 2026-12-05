<?php

namespace App\Models;

use App\Enums\StepProgressStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

#[Fillable(['build_id', 'position', 'title', 'est_minutes', 'is_free_preview', 'blocks'])]
class Step extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'est_minutes' => 'integer',
            'is_free_preview' => 'boolean',
            'blocks' => 'array',
        ];
    }

    public function build(): BelongsTo
    {
        return $this->belongsTo(Build::class);
    }

    public function hasRequiredCheckpoint(): bool
    {
        return collect($this->blocks ?? [])->contains(
            fn (array $block): bool => ($block['type'] ?? null) === 'checkpoint'
                && (bool) ($block['data']['required'] ?? false),
        );
    }

    public function endsWithRequiredCheckpoint(): bool
    {
        $last = collect($this->blocks ?? [])->last();

        return is_array($last)
            && ($last['type'] ?? null) === 'checkpoint'
            && (bool) ($last['data']['required'] ?? false);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function checkpointBlocks(): Collection
    {
        return collect($this->blocks ?? [])
            ->filter(fn (array $block): bool => ($block['type'] ?? null) === 'checkpoint')
            ->values();
    }

    public function progressFor(User $user): ?StepProgress
    {
        return StepProgress::query()
            ->where('user_id', $user->id)
            ->where('step_id', $this->id)
            ->first();
    }

    public function isCompletedBy(User $user): bool
    {
        return StepProgress::query()
            ->where('user_id', $user->id)
            ->where('step_id', $this->id)
            ->where('status', StepProgressStatus::Completed->value)
            ->exists();
    }
}
