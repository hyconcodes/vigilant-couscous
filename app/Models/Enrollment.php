<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'enrollable_type', 'enrollable_id', 'last_step_id', 'started_at', 'completed_at'])]
class Enrollment extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrollable(): MorphTo
    {
        return $this->morphTo();
    }

    public function lastStep(): BelongsTo
    {
        return $this->belongsTo(Step::class, 'last_step_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
