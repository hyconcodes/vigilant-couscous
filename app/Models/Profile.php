<?php

namespace App\Models;

use App\Enums\ThemePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['user_id', 'headline', 'bio', 'avatar_path', 'links', 'notification_preferences', 'mentor_bio', 'theme'])]
class Profile extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'links' => 'array',
            'notification_preferences' => 'array',
            'theme' => ThemePreference::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        try {
            return Storage::disk('r2')->url($this->avatar_path);
        } catch (\Throwable) {
            return null;
        }
    }
}
