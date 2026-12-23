<?php

namespace App\Models;

use App\Enums\BuildStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'title'])]
class PersonalPlaylist extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PersonalPlaylistItem::class);
    }

    public function builds(): BelongsToMany
    {
        return $this->belongsToMany(Build::class, 'personal_playlist_items', 'personal_playlist_id', 'build_id')
            ->where('builds.status', '!=', BuildStatus::Suspended->value)
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('personal_playlist_items.position');
    }
}
