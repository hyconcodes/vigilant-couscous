<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['personal_playlist_id', 'build_id', 'position'])]
class PersonalPlaylistItem extends Model
{
    public function playlist(): BelongsTo
    {
        return $this->belongsTo(PersonalPlaylist::class, 'personal_playlist_id');
    }

    public function build(): BelongsTo
    {
        return $this->belongsTo(Build::class);
    }
}
