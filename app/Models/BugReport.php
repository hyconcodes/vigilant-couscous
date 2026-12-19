<?php

namespace App\Models;

use App\Enums\BugStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'subject',
    'description',
    'error_output',
    'screenshot_path',
    'page_url',
    'user_agent',
    'status',
    'admin_note',
    'resolved_at',
    'resolved_by',
])]
class BugReport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BugStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function hasScreenshot(): bool
    {
        return is_string($this->screenshot_path) && $this->screenshot_path !== '';
    }
}
