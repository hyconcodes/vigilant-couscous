<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Playlist;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;

final class CreatePlaylist
{
    /**
     * @param  array{title: string, summary?: string|null, description?: string|null, topic_id?: int|null, level?: string|null, access?: string|null}  $data
     */
    public function handle(User $owner, array $data): Playlist
    {
        $topicId = (int) ($data['topic_id'] ?? 0);
        $topic = $topicId > 0 ? Topic::query()->find($topicId) : null;
        $title = trim($data['title']);

        return Playlist::query()->create([
            'owner_id' => $owner->id,
            'title' => $title,
            'slug' => Slug::unique($title, 'playlists'),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'description' => $data['description'] ?? null,
            'topic_id' => $topic?->id,
            'level' => Level::tryFrom($data['level'] ?? '') ?? Level::Beginner,
            'access' => AccessType::tryFrom($data['access'] ?? '') ?? AccessType::Free,
            'status' => BuildStatus::Draft,
        ]);
    }
}
