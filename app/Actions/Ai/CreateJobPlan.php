<?php

namespace App\Actions\Ai;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\PathPhase;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;

final class CreateJobPlan
{
    public function __construct(private readonly CreateAiBuildDraft $createBuild) {}

    /**
     * @param  array{title: string, summary: string, skills: list<string>, output_type: string, builds: list<array<string, mixed>>, phases: list<array{title: string, description: string, build_indexes: list<int>}>}  $plan
     */
    public function handle(User $owner, array $plan, int $topicId, string $level): Build|Path|Playlist
    {
        $topic = Topic::query()->findOrFail($topicId);
        $level = Level::tryFrom($level) ?? Level::Beginner;

        return DB::transaction(function () use ($owner, $plan, $topic, $level): Build|Path|Playlist {
            if ($plan['output_type'] === 'build') {
                return $this->createBuild->handle(
                    $owner,
                    $plan['builds'][0],
                    $topic->id,
                    BuildOrigin::AiLearner,
                    AccessType::Free,
                );
            }

            $builds = [];

            foreach ($plan['builds'] as $draft) {
                $builds[] = $this->createBuild->handle(
                    $owner,
                    $draft,
                    $topic->id,
                    BuildOrigin::AiLearner,
                    AccessType::Free,
                );
            }

            if ($plan['output_type'] === 'playlist') {
                $playlist = Playlist::query()->create([
                    'owner_id' => $owner->id,
                    'title' => $plan['title'],
                    'slug' => Slug::unique($plan['title'], 'playlists'),
                    'summary' => $plan['summary'],
                    'description' => null,
                    'topic_id' => $topic->id,
                    'level' => $level,
                    'access' => AccessType::Free,
                    'status' => BuildStatus::Draft,
                ]);

                foreach ($builds as $position => $build) {
                    PlaylistItem::query()->create([
                        'playlist_id' => $playlist->id,
                        'itemable_type' => Build::class,
                        'itemable_id' => $build->id,
                        'position' => $position + 1,
                    ]);
                }

                return $playlist->refresh()->load('items.itemable');
            }

            $path = Path::query()->create([
                'owner_id' => $owner->id,
                'title' => $plan['title'],
                'slug' => Slug::unique($plan['title'], 'paths'),
                'summary' => $plan['summary'],
                'goal' => $plan['summary'],
                'level' => $level,
                'topic_id' => $topic->id,
                'access' => AccessType::Free,
                'status' => BuildStatus::Draft,
            ]);

            foreach ($plan['phases'] as $phasePosition => $phase) {
                $phaseModel = PathPhase::query()->create([
                    'path_id' => $path->id,
                    'position' => $phasePosition + 1,
                    'title' => $phase['title'],
                    'description' => $phase['description'],
                ]);

                foreach ($phase['build_indexes'] as $itemPosition => $buildIndex) {
                    $build = $builds[$buildIndex] ?? null;

                    if (! $build) {
                        continue;
                    }

                    PathItem::query()->create([
                        'phase_id' => $phaseModel->id,
                        'itemable_type' => Build::class,
                        'itemable_id' => $build->id,
                        'position' => $itemPosition + 1,
                        'why' => $phase['description'],
                    ]);
                }
            }

            return $path->refresh()->load('phases.items.itemable');
        });
    }
}
