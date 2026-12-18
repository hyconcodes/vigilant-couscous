<?php

namespace App\Models;

use App\Enums\AdminEmailStatus;
use Database\Factories\AdminEmailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'subject', 'body_markdown', 'recipients', 'recipients_count', 'attachments', 'status', 'error', 'sent_at'])]
class AdminEmail extends Model
{
    /** @use HasFactory<AdminEmailFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recipients' => 'array',
            'attachments' => 'array',
            'recipients_count' => 'integer',
            'status' => AdminEmailStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
