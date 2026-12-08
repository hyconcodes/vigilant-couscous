<?php

namespace App\Models;

use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['user_id', 'kind', 'input', 'output', 'status', 'model', 'tokens_in', 'tokens_out', 'latency_ms', 'error', 'subject_type', 'subject_id'])]
class AiGeneration extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AiGenerationKind::class,
            'input' => 'array',
            'output' => 'array',
            'status' => AiGenerationStatus::class,
            'tokens_in' => 'integer',
            'tokens_out' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function isFinished(): bool
    {
        return $this->status->isFinished();
    }
}
