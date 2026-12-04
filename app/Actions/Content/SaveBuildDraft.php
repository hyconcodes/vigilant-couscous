<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\Level;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Step;
use App\Support\Content\BlockSchema;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;

final class SaveBuildDraft
{
    /**
     * @param  array{title?: string, slug?: string, summary?: string|null, level?: string|null, topic_id?: int, access?: string|null, visibility?: string|null, cover_path?: string|null}  $data
     * @param  array<int, array{id?: int|null, title?: string, est_minutes?: int|string|null, is_free_preview?: bool, blocks?: array<int, mixed>}>  $steps
     */
    public function handle(Build $build, array $data, array $steps): Build
    {
        return DB::transaction(function () use ($build, $data, $steps): Build {
            $title = trim((string) ($data['title'] ?? $build->title));
            $title = $title !== '' ? $title : $build->title;

            $slug = $build->isPublished()
                ? $build->slug
                : Slug::unique(
                    trim((string) ($data['slug'] ?? '')) !== '' ? $data['slug'] : $title,
                    'builds',
                    $build->id,
                );

            $build->fill([
                'title' => $title,
                'slug' => $slug,
                'summary' => trim((string) ($data['summary'] ?? $build->summary)),
                'level' => Level::tryFrom($data['level'] ?? '') ?? $build->level ?? Level::Beginner,
                'topic_id' => (int) ($data['topic_id'] ?? $build->topic_id),
                'access' => AccessType::tryFrom($data['access'] ?? '') ?? $build->access ?? AccessType::Free,
                'visibility' => Visibility::tryFrom($data['visibility'] ?? '') ?? $build->visibility ?? Visibility::Public,
                'cover_path' => $data['cover_path'] ?? $build->cover_path,
            ])->save();

            $this->syncSteps($build, $steps);

            return $build->refresh()->load('steps');
        });
    }

    /**
     * @param  array<int, array{id?: int|null, title?: string, est_minutes?: int|string|null, is_free_preview?: bool, blocks?: array<int, mixed>}>  $steps
     */
    private function syncSteps(Build $build, array $steps): void
    {
        $keptIds = [];

        foreach (array_values($steps) as $position => $stepData) {
            $step = isset($stepData['id']) && $stepData['id']
                ? $build->steps()->whereKey($stepData['id'])->first()
                : null;

            if (! $step) {
                $step = new Step(['build_id' => $build->id]);
            }

            $step->fill([
                'position' => $position + 1,
                'title' => trim((string) ($stepData['title'] ?? '')) ?: 'Untitled step',
                'est_minutes' => max(1, (int) ($stepData['est_minutes'] ?? 10)),
                'is_free_preview' => (bool) ($stepData['is_free_preview'] ?? false),
                'blocks' => BlockSchema::normalize(
                    is_array($stepData['blocks'] ?? null) ? $stepData['blocks'] : [],
                ),
            ])->save();

            $keptIds[] = $step->id;
        }

        if ($keptIds === []) {
            $build->steps()->delete();
        } else {
            $build->steps()->whereNotIn('id', $keptIds)->delete();
        }
    }
}
