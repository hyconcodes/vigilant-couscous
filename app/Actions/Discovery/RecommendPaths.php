<?php

namespace App\Actions\Discovery;

use App\Enums\Level;
use App\Models\Path;
use Illuminate\Support\Collection;

final class RecommendPaths
{
    /**
     * @param  array<string, mixed>  $answers
     * @return Collection<int, Path>
     */
    public function handle(array $answers): Collection
    {
        $topicIds = array_map('intval', (array) ($answers['topics'] ?? []));
        $level = Level::tryFrom((string) ($answers['level'] ?? '')) ?? Level::Beginner;

        $recommendations = Path::query()
            ->published()
            ->with('topic')
            ->get()
            ->sortByDesc(fn (Path $path): int => $this->score($path, $topicIds, $level, (string) ($answers['goal'] ?? '')))
            ->values();

        if ($level === Level::Beginner) {
            $zeroPath = $recommendations->first(fn (Path $path): bool => $path->isZeroPath());

            if ($zeroPath) {
                $recommendations = $recommendations
                    ->reject(fn (Path $path): bool => $path->getKey() === $zeroPath->getKey())
                    ->prepend($zeroPath)
                    ->values();
            }
        }

        return $recommendations->take(3)->values();
    }

    /**
     * @param  list<int>  $topicIds
     */
    private function score(Path $path, array $topicIds, Level $level, string $goal): int
    {
        $score = 0;

        if (in_array($path->topic_id, $topicIds, true)) {
            $score += 5;
        }

        if ($path->level === $level) {
            $score += 2;
        }

        $goalWords = match ($goal) {
            'get_job' => ['job', 'career', 'professional', 'work'],
            'build_project' => ['build', 'project', 'portfolio', 'ship'],
            'change_career' => ['career', 'switch', 'job', 'professional'],
            default => ['learn', 'start', 'beginner', 'curious'],
        };

        $haystack = mb_strtolower($path->title.' '.$path->summary.' '.$path->goal);

        foreach ($goalWords as $word) {
            if (str_contains($haystack, $word)) {
                $score += 1;
            }
        }

        return $score;
    }
}
