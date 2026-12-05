<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['phase_id', 'itemable_type', 'itemable_id', 'position', 'why'])]
class PathItem extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function phase(): BelongsTo
    {
        return $this->belongsTo(PathPhase::class, 'phase_id');
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }
}
