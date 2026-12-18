<?php

namespace App\Actions\Ai;

use App\Enums\AccessType;
use App\Enums\BuildOrigin;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Step;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\BlockSchema;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;

final class CreateAiBuildDraft
{
    /**
     * @param  array{title: string, summary: string, level: string, est_minutes: int, steps: list<array{title: string, est_minutes: int, blocks: list<array<string, mixed>>}>}  $draft
     */
    public function handle(
        User $owner,
        array $draft,
        int $topicId,
        BuildOrigin $origin,
        AccessType $access = AccessType::Free,
    ): Build {
        $topic = Topic::query()->findOrFail($topicId);

        return DB::transaction(function () use ($owner, $draft, $topic, $origin, $access): Build {
            $build = Build::query()->create([
                'owner_id' => $owner->id,
                'origin' => $origin,
                'title' => $draft['title'],
                'slug' => Slug::unique($draft['title'], 'builds'),
                'summary' => $draft['summary'],
                'level' => Level::tryFrom($draft['level']) ?? Level::Beginner,
                'topic_id' => $topic->id,
                'access' => $access,
                'status' => BuildStatus::Draft,
                'visibility' => $origin === BuildOrigin::AiLearner ? Visibility::Private : Visibility::Public,
                'ai_assisted' => true,
            ]);

            foreach (array_values($draft['steps']) as $position => $step) {
                Step::query()->create([
                    'build_id' => $build->id,
                    'position' => $position + 1,
                    'title' => $step['title'],
                    'est_minutes' => $step['est_minutes'],
                    'is_free_preview' => false,
                    'blocks' => BlockSchema::normalize(BlockSchema::sanitizeAiImageBlocks($step['blocks'])),
                ]);
            }

            return $build->refresh()->load('steps', 'topic');
        });
    }
}
