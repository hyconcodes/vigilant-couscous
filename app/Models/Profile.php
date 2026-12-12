<?php

namespace App\Models;

use App\Enums\ThemePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'headline', 'bio', 'avatar_path', 'avatar_source', 'terms_accepted_at', 'terms_version', 'links', 'notification_preferences', 'mentor_bio', 'theme'])]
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
            'terms_accepted_at' => 'datetime',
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
            $disk = $this->avatar_source === 'google' ? 'public' : 'r2';

            return Storage::disk($disk)->url($this->avatar_path);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    public function missingFields(): array
    {
        $this->loadMissing('user');

        $missing = [];

        if (trim((string) $this->user?->name) === '') {
            $missing[] = 'name';
        }

        if (trim((string) $this->user?->username) === '') {
            $missing[] = 'username';
        }

        if ($this->terms_accepted_at === null) {
            $missing[] = 'terms_accepted_at';
        }

        return $missing;
    }

    public function isComplete(): bool
    {
        return $this->missingFields() === [];
    }

    public function suggestedNameFromEmail(): string
    {
        $this->loadMissing('user');
        $email = (string) $this->user?->email;
        $local = str_contains($email, '@') ? strstr($email, '@', true) : $email;

        return Str::title(str_replace(['.', '_', '-'], ' ', (string) $local));
    }
}
