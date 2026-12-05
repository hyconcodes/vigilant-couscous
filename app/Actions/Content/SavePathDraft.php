<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\PathPhase;
use App\Models\Playlist;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SavePathDraft
{
    /**
     * @param  array{title?: string, slug?: string, summary?: string|null, goal?: string|null, level?: string|null, topic_id?: int|null, access?: string|null, cover_path?: string|null}  $data
     * @param  array<int, array{id?: int|null, title?: string, description?: string|null, items?: array<int, array{type: string, id: int|string, why?: string|null}>}>  $phases
     */
    public function handle(Path $path, array $data, array $phases): Path
    {
        return DB::transaction(function () use ($path, $data, $phases): Path {
            $title = trim((string) ($data['title'] ?? $path->title));
            $title = $title !== '' ? $title : $path->title;

            $slug = $path->isPublished()
                ? $path->slug
                : Slug::unique(
                    trim((string) ($data['slug'] ?? '')) !== '' ? $data['slug'] : $title,
                    'paths',
                    $path->id,
                );

            $path->fill([
                'title' => $title,
                'slug' => $slug,
                'summary' => trim((string) ($data['summary'] ?? $path->summary)),
                'goal' => trim((string) ($data['goal'] ?? $path->goal)),
                'level' => Level::tryFrom($data['level'] ?? '') ?? $path->level ?? Level::Beginner,
                'topic_id' => (int) ($data['topic_id'] ?? $path->topic_id),
                'access' => AccessType::tryFrom($data['access'] ?? '') ?? $path->access ?? AccessType::Free,
                'cover_path' => $data['cover_path'] ?? $path->cover_path,
            ])->save();

            $keptPhaseIds = [];

            foreach (array_values($phases) as $phasePosition => $phaseData) {
                $phase = isset($phaseData['id']) && $phaseData['id']
                    ? $path->phases()->whereKey($phaseData['id'])->first()
                    : null;

                if (! $phase) {
                    $phase = new PathPhase(['path_id' => $path->id]);
                }

                $phase->fill([
                    'position' => $phasePosition + 1,
                    'title' => trim((string) ($phaseData['title'] ?? '')) ?: 'New phase',
                    'description' => $phaseData['description'] ?? null,
                ])->save();

                $keptPhaseIds[] = $phase->id;

                $phase->items()->delete();
                $seen = [];

                foreach (array_values($phaseData['items'] ?? []) as $item) {
                    $type = match ($item['type'] ?? '') {
                        'build' => Build::class,
                        'course' => Course::class,
                        'playlist' => Playlist::class,
                        default => null,
                    };

                    $id = (int) ($item['id'] ?? 0);

                    if (! $type || $id <= 0) {
                        throw new InvalidArgumentException('A Path item must be a published Build, Course or Playlist.');
                    }

                    if (! $type::query()->published()->whereKey($id)->exists()) {
                        throw new InvalidArgumentException('Only published content can be added to a Path.');
                    }

                    $key = $type.':'.$id;

                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;

                    PathItem::query()->create([
                        'phase_id' => $phase->id,
                        'itemable_type' => $type,
                        'itemable_id' => $id,
                        'position' => count($seen),
                        'why' => $item['why'] ?? null,
                    ]);
                }
            }

            if ($keptPhaseIds === []) {
                $path->phases()->delete();
            } else {
                $path->phases()->whereNotIn('id', $keptPhaseIds)->delete();
            }

            return $path->refresh()->load('phases.items.itemable');
        });
    }
}
