<?php

namespace App\Models;

use App\Enums\MentorApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'pitch', 'expertise', 'sample_links', 'status', 'reviewed_by', 'reviewed_at', 'note'])]
class MentorApplication extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sample_links' => 'array',
            'status' => MentorApplicationStatus::class,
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

    public function scopePending(Builder $query): void
    {
        $query->where('status', MentorApplicationStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === MentorApplicationStatus::Pending;
    }
}
