<?php

namespace App\Models;

use Database\Factories\BethMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['beth_conversation_id', 'role', 'content', 'prompt', 'action', 'selection', 'ai_generation_id'])]
class BethMessage extends Model
{
    /** @use HasFactory<BethMessageFactory> */
    use HasFactory;

    public const RoleUser = 'user';

    public const RoleAssistant = 'assistant';

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(BethConversation::class, 'beth_conversation_id');
    }

    public function generation(): BelongsTo
    {
        return $this->belongsTo(AiGeneration::class, 'ai_generation_id');
    }

    public function isUser(): bool
    {
        return $this->role === self::RoleUser;
    }

    public function isAssistant(): bool
    {
        return $this->role === self::RoleAssistant;
    }
}
