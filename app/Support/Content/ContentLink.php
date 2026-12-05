<?php

namespace App\Support\Content;

use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use Illuminate\Database\Eloquent\Model;

final class ContentLink
{
    public static function url(?Model $item): ?string
    {
        return match (true) {
            $item instanceof Build => route('builds.show', $item),
            $item instanceof Course => route('courses.show', $item),
            $item instanceof Playlist => route('playlists.show', $item),
            $item instanceof Path => route('paths.show', $item),
            default => null,
        };
    }

    public static function typeLabel(?Model $item): string
    {
        return match (true) {
            $item instanceof Build => 'Build',
            $item instanceof Course => 'Course',
            $item instanceof Playlist => 'Playlist',
            $item instanceof Path => 'Path',
            default => 'Item',
        };
    }

    public static function totalMinutes(?Model $item): int
    {
        return method_exists($item, 'totalMinutes') ? (int) $item->totalMinutes() : 0;
    }
}
