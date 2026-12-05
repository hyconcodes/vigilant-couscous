<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SavePlaylistDraft
{
    /**
     * @param  array{title?: string, slug?: string, summary?: string|null, description?: string|null, topic_id?: int|null, level?: string|null, access?: string|null, cover_path?: string|null}  $data
     * @param  array<int, array{type: string, id: int|string, note?: string|null}>  $items
     */
    public function handle(Playlist $playlist, array $data, array $items): Playlist
    {
        return DB::transaction(function () use ($playlist, $data, $items): Playlist {
            $title = trim((string) ($data['title'] ?? $playlist->title));
            $title = $title !== '' ? $title : $playlist->title;

            $slug = $playlist->isPublished()
                ? $playlist->slug
                : Slug::unique(
                    trim((string) ($data['slug'] ?? '')) !== '' ? $data['slug'] : $title,
                    'playlists',
                    $playlist->id,
                );

            $topicId = (int) ($data['topic_id'] ?? $playlist->topic_id ?? 0);

            $playlist->fill([
                'title' => $title,
                'slug' => $slug,
                'summary' => trim((string) ($data['summary'] ?? $playlist->summary)),
                'description' => $data['description'] ?? $playlist->description,
                'topic_id' => $topicId > 0 ? $topicId : null,
                'level' => Level::tryFrom($data['level'] ?? '') ?? $playlist->level ?? Level::Beginner,
                'access' => AccessType::tryFrom($data['access'] ?? '') ?? $playlist->access ?? AccessType::Free,
                'cover_path' => $data['cover_path'] ?? $playlist->cover_path,
            ])->save();

            $playlist->items()->delete();

            $seen = [];

            foreach (array_values($items) as $index => $item) {
                $type = match ($item['type'] ?? '') {
                    'build' => Build::class,
                    'course' => Course::class,
                    default => null,
                };

                $id = (int) ($item['id'] ?? 0);

                if (! $type || $id <= 0) {
                    throw new InvalidArgumentException('A Playlist item must be a published Build or Course.');
                }

                if (! $type::query()->published()->whereKey($id)->exists()) {
                    throw new InvalidArgumentException('Only published Builds and Courses can be added to a Playlist.');
                }

                $key = $type.':'.$id;

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;

                PlaylistItem::query()->create([
                    'playlist_id' => $playlist->id,
                    'itemable_type' => $type,
                    'itemable_id' => $id,
                    'position' => count($seen),
                    'note' => $item['note'] ?? null,
                ]);
            }

            return $playlist->refresh()->load('items.itemable');
        });
    }
}
