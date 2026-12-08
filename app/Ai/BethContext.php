<?php

namespace App\Ai;

use App\Models\Build;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\PathPhase;
use App\Models\Step;
use App\Models\User;
use App\Support\Content\ContentLink;
use App\Support\Discovery\PathProgress;
use Illuminate\Support\Collection;

final class BethContext
{
    public function __construct(private readonly PathProgress $pathProgress) {}

    /**
     * @return array<string, mixed>
     */
    public function for(User $user, Build $build, ?Step $step = null): array
    {
        $build->loadMissing(['steps', 'topic']);
        $completedIds = $build->completedStepIdsFor($user);
        $steps = $build->steps;

        $completedTitles = $steps
            ->filter(fn (Step $item): bool => in_array($item->id, $completedIds, true))
            ->pluck('title')
            ->values()
            ->all();

        $remainingTitles = $steps
            ->reject(fn (Step $item): bool => in_array($item->id, $completedIds, true))
            ->pluck('title')
            ->values()
            ->all();

        return [
            'learner' => [
                'name' => $user->name,
                'role' => $user->role->value,
            ],
            'current_build' => [
                'title' => $build->title,
                'summary' => $build->summary,
                'topic' => $build->topic?->name,
                'level' => $build->level->value,
                'origin' => $build->origin->value,
                'status' => $build->status->value,
                'steps_total' => $steps->count(),
                'steps_done' => count($completedIds),
                'steps_left' => $remainingTitles,
                'steps_completed' => $completedTitles,
            ],
            'current_step' => $step ? [
                'title' => $step->title,
                'position' => $step->position,
                'est_minutes' => $step->est_minutes,
                'completed' => in_array($step->id, $completedIds, true),
            ] : null,
            'paths' => $this->pathsContaining($user, $build),
            'recent_builds' => $this->recentBuilds($user),
            'portfolio' => $this->portfolio($user),
            'owned_content' => $this->ownedContent($user),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pathsContaining(User $user, Build $build): array
    {
        $phaseIds = PathItem::query()
            ->where('itemable_type', Build::class)
            ->where('itemable_id', $build->id)
            ->pluck('phase_id');

        /** @var Collection<int, Path> $paths */
        $paths = PathPhase::query()
            ->whereIn('id', $phaseIds)
            ->with('path')
            ->get()
            ->pluck('path')
            ->filter()
            ->unique('id')
            ->take(3)
            ->values();

        return $paths->map(function (Path $path) use ($user): array {
            $path->load('phases.items.itemable');
            $progress = $this->pathProgress->for($path, $user);

            return [
                'title' => $path->title,
                'goal' => $path->goal,
                'level' => $path->level->value,
                'percent' => $progress['percent'],
                'done' => $progress['done'],
                'total' => $progress['total'],
                'next' => $progress['next']?->itemable?->title,
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentBuilds(User $user): array
    {
        return $user->enrollments()
            ->with('enrollable')
            ->latest('updated_at')
            ->take(5)
            ->get()
            ->filter(fn ($enrollment): bool => $enrollment->enrollable instanceof Build)
            ->map(fn ($enrollment): array => [
                'title' => $enrollment->enrollable->title,
                'completed_at' => $enrollment->completed_at?->toDateString(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function portfolio(User $user): array
    {
        $showcases = $user->showcases()
            ->latest('published_at')
            ->take(5)
            ->get(['title', 'skills', 'visibility', 'status', 'published_at']);

        return [
            'count' => $user->showcases()->count(),
            'recent' => $showcases->map(fn ($showcase): array => [
                'title' => $showcase->title,
                'skills' => $showcase->skills ?? [],
                'visibility' => $showcase->visibility?->value,
                'status' => $showcase->status->value,
            ])->all(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function ownedContent(User $user): array
    {
        return $user->entitlements()
            ->active()
            ->with('sellable')
            ->latest('granted_at')
            ->take(5)
            ->get()
            ->filter(fn ($entitlement): bool => $entitlement->sellable !== null)
            ->map(fn ($entitlement): array => [
                'title' => $entitlement->sellable->title,
                'type' => ContentLink::typeLabel($entitlement->sellable),
            ])
            ->values()
            ->all();
    }
}
