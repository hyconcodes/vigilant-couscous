<?php

namespace App\Support\Admin;

use App\Enums\BuildStatus;
use App\Enums\StepProgressStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\CourseItem;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Step;
use App\Models\StepProgress;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

final class ContentCatalog
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function items(string $type, string $status, string $search): Collection
    {
        $models = collect();

        if (in_array($type, ['all', 'build'], true)) {
            $models = $models->concat(Build::query()->with(['owner', 'topic'])->get());
        }

        if (in_array($type, ['all', 'course'], true)) {
            $models = $models->concat(Course::query()->with(['owner', 'topic'])->get());
        }

        if (in_array($type, ['all', 'playlist'], true)) {
            $models = $models->concat(Playlist::query()->with(['owner', 'topic'])->get());
        }

        if (in_array($type, ['all', 'path'], true)) {
            $models = $models->concat(Path::query()->with(['owner', 'topic'])->get());
        }

        $search = mb_strtolower(trim($search));

        return $models
            ->filter(fn (Model $content): bool => $this->matchesSearch($content, $search))
            ->filter(fn (Model $content): bool => $this->matchesStatus($content, $status))
            ->sortByDesc(fn (Model $content): int => $content->updated_at?->timestamp ?? 0)
            ->values()
            ->map(fn (Model $content): array => [
                'key' => strtolower(class_basename($content)).'-'.$content->getKey(),
                'type' => class_basename($content),
                'type_label' => match (true) {
                    $content instanceof Build => 'Build',
                    $content instanceof Course => 'Course',
                    $content instanceof Playlist => 'Playlist',
                    $content instanceof Path => 'Path',
                    default => 'Content',
                },
                'model' => $content,
                'title' => $content->title,
                'status' => $content->status,
                'is_suspended' => $content->status === BuildStatus::Suspended,
                'access' => $content->access,
                'owner' => $content->owner,
                'topic' => $content->topic,
                'updated_at' => $content->updated_at,
                'edit_url' => $this->editUrl($content),
                'public_url' => $this->publicUrl($content),
            ]);
    }

    /**
     * @return array{learner_count: int, total_steps: int, learners: Collection<int, array<string, mixed>>}
     */
    public function insight(Model $content): array
    {
        $stepIds = $this->stepIds($content);
        $totalSteps = count($stepIds);

        if ($totalSteps === 0) {
            return ['learner_count' => 0, 'total_steps' => 0, 'learners' => collect()];
        }

        $learnerCount = StepProgress::query()
            ->whereIn('step_id', $stepIds)
            ->distinct()
            ->count('user_id');

        $rows = StepProgress::query()
            ->whereIn('step_id', $stepIds)
            ->selectRaw(
                'user_id, count(distinct step_id) as touched, sum(case when status = ? then 1 else 0 end) as done, max(updated_at) as last_at',
                [StepProgressStatus::Completed->value],
            )
            ->groupBy('user_id')
            ->orderByDesc('done')
            ->limit(25)
            ->get();

        $users = User::query()
            ->whereIn('id', $rows->pluck('user_id'))
            ->get(['id', 'name', 'username'])
            ->keyBy('id');

        $learners = $rows
            ->map(fn ($row): array => [
                'user' => $users->get($row->user_id),
                'done' => (int) $row->done,
                'total' => $totalSteps,
                'percent' => $totalSteps > 0 ? (int) round(((int) $row->done / $totalSteps) * 100) : 0,
                'last_at' => $row->last_at ? Carbon::parse($row->last_at) : null,
            ])
            ->filter(fn (array $row): bool => $row['user'] !== null)
            ->values();

        return [
            'learner_count' => (int) $learnerCount,
            'total_steps' => $totalSteps,
            'learners' => $learners,
        ];
    }

    /**
     * @return list<int>
     */
    public function buildIds(Model $content): array
    {
        return $this->collectBuildIds($content, []);
    }

    /**
     * @return list<int>
     */
    private function collectBuildIds(Model $content, array $visited): array
    {
        $key = $content::class.'-'.$content->getKey();

        if (isset($visited[$key])) {
            return [];
        }

        $visited[$key] = true;

        if ($content instanceof Build) {
            return [(int) $content->id];
        }

        if ($content instanceof Course) {
            return CourseItem::query()
                ->where('course_id', $content->id)
                ->pluck('build_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        if ($content instanceof Playlist) {
            $ids = [];

            foreach (PlaylistItem::query()->where('playlist_id', $content->id)->get() as $item) {
                if ($item->itemable !== null) {
                    $ids = array_merge($ids, $this->collectBuildIds($item->itemable, $visited));
                }
            }

            return array_values(array_unique($ids));
        }

        if ($content instanceof Path) {
            $phaseIds = $content->phases()->pluck('id');
            $ids = [];

            foreach (PathItem::query()->whereIn('phase_id', $phaseIds)->get() as $item) {
                if ($item->itemable !== null) {
                    $ids = array_merge($ids, $this->collectBuildIds($item->itemable, $visited));
                }
            }

            return array_values(array_unique($ids));
        }

        return [];
    }

    /**
     * @return list<int>
     */
    private function stepIds(Model $content): array
    {
        $buildIds = $this->buildIds($content);

        if ($buildIds === []) {
            return [];
        }

        return Step::query()
            ->whereIn('build_id', $buildIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function matchesSearch(Model $content, string $search): bool
    {
        if ($search === '') {
            return true;
        }

        $haystack = mb_strtolower(implode(' ', [
            (string) $content->title,
            (string) $content->slug,
            (string) $content->owner?->name,
            (string) $content->topic?->name,
        ]));

        return str_contains($haystack, $search);
    }

    private function matchesStatus(Model $content, string $status): bool
    {
        return match ($status) {
            'published' => $content->status === BuildStatus::Published,
            'suspended' => $content->status === BuildStatus::Suspended,
            'review' => $content->status === BuildStatus::PendingReview,
            'draft' => in_array($content->status, [BuildStatus::Draft, BuildStatus::Declined, BuildStatus::Unpublished], true),
            default => true,
        };
    }

    private function editUrl(Model $content): string
    {
        return match (true) {
            $content instanceof Build => route('studio.builds.edit', $content->id),
            $content instanceof Course => route('studio.courses.edit', $content->id),
            $content instanceof Playlist => route('studio.playlists.edit', $content->id),
            $content instanceof Path => route('studio.paths.edit', $content->id),
            default => route('admin.dashboard'),
        };
    }

    private function publicUrl(Model $content): ?string
    {
        return match (true) {
            $content instanceof Build => route('builds.show', $content),
            $content instanceof Course => route('courses.show', $content),
            $content instanceof Playlist => route('playlists.show', $content),
            $content instanceof Path => route('paths.show', $content),
            default => null,
        };
    }
}
