<?php

namespace App\Support\Discovery;

use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\Playlist;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class PathProgress
{
    /**
     * @return array{total: int, done: int, percent: int, completed_ids: list<int>, next: PathItem|null}
     */
    public function for(Path $path, User $user): array
    {
        $total = 0;
        $done = 0;
        $completedIds = [];
        $next = null;

        foreach ($path->phases as $phase) {
            foreach ($phase->items as $item) {
                $total++;
                $content = $item->itemable;

                if ($this->isComplete($content, $user)) {
                    $done++;
                    $completedIds[] = $item->id;
                } elseif (! $next) {
                    $next = $item;
                }
            }
        }

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total === 0 ? 0 : (int) round($done / $total * 100),
            'completed_ids' => $completedIds,
            'next' => $next,
        ];
    }

    private function isComplete(?Model $content, User $user): bool
    {
        return match (true) {
            $content instanceof Build => $this->buildComplete($content, $user),
            $content instanceof Course => $this->courseComplete($content, $user),
            $content instanceof Playlist => $this->playlistComplete($content, $user),
            default => false,
        };
    }

    private function buildComplete(Build $build, User $user): bool
    {
        $steps = $build->steps;

        return $steps->isNotEmpty()
            && count($build->completedStepIdsFor($user)) >= $steps->count();
    }

    private function courseComplete(Course $course, User $user): bool
    {
        $builds = $course->items->pluck('build')->filter();

        return $builds->isNotEmpty()
            && $builds->every(fn (Build $build): bool => $this->buildComplete($build, $user));
    }

    private function playlistComplete(Playlist $playlist, User $user): bool
    {
        $items = $playlist->items->pluck('itemable')->filter();

        return $items->isNotEmpty()
            && $items->every(fn (Model $item): bool => $this->isComplete($item, $user));
    }
}
