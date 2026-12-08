<?php

namespace App\Ai\Validators;

use App\Ai\InvalidAiOutputException;

final class JobPlanValidator
{
    public function __construct(private readonly BuildDraftValidator $builds) {}

    /**
     * @param  array<string, mixed>  $output
     * @return array{title: string, summary: string, skills: list<string>, output_type: string, builds: list<array<string, mixed>>, phases: list<array{title: string, description: string, build_indexes: list<int>}>}
     */
    public function validate(array $output, ?string $expectedOutputType = null): array
    {
        $output = $this->normalizeShape($output, $expectedOutputType);

        $title = mb_substr(trim((string) ($output['title'] ?? '')), 0, 160);
        $summary = mb_substr(trim((string) ($output['summary'] ?? '')), 0, 2000);
        $outputType = $this->normalizeOutputType((string) ($output['output_type'] ?? ''));
        $skills = $output['skills'] ?? [];
        $builds = $output['builds'] ?? null;

        if ($expectedOutputType !== null && in_array($expectedOutputType, ['build', 'path', 'playlist'], true)) {
            $outputType = $expectedOutputType;
        }

        if ($title === '' || $summary === '') {
            throw new InvalidAiOutputException('The plan needs a title and summary.');
        }

        if (! in_array($outputType, ['build', 'path', 'playlist'], true)) {
            throw new InvalidAiOutputException('The plan output type is invalid.');
        }

        if (! is_array($builds) || $builds === []) {
            throw new InvalidAiOutputException('The plan needs at least one Build.');
        }

        $skills = is_array($skills) ? $skills : [];
        $skills = collect($skills)
            ->filter(fn ($skill): bool => is_string($skill) && trim($skill) !== '')
            ->map(fn (string $skill): string => mb_substr(trim($skill), 0, 60))
            ->unique()
            ->take(12)
            ->values()
            ->all();

        $builds = array_slice(array_values($builds), 0, 4);

        if ($outputType === 'build') {
            $builds = array_slice($builds, 0, 1);
        }

        $validatedBuilds = [];

        foreach ($builds as $index => $build) {
            if (! is_array($build)) {
                throw new InvalidAiOutputException('Build '.($index + 1).' is not valid.');
            }

            $validatedBuilds[] = $this->builds->validate($build);
        }

        $phases = [];

        if ($outputType === 'path') {
            $phases = $this->phases($output['phases'] ?? null, count($validatedBuilds));
        }

        return [
            'title' => $title,
            'summary' => $summary,
            'skills' => $skills,
            'output_type' => $outputType,
            'builds' => $validatedBuilds,
            'phases' => $phases,
        ];
    }

    /**
     * Many providers ignore the JSON Schema and return a rich plan with their
     * own key names. Normalize the common shapes before validating.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function normalizeShape(array $output, ?string $expectedOutputType = null): array
    {
        if (! isset($output['output_type']) && isset($output['type'])) {
            $output['output_type'] = $output['type'];
        }

        if (! isset($output['skills']) && isset($output['skills_covered'])) {
            $output['skills'] = $output['skills_covered'];
        }

        $outputType = $this->normalizeOutputType((string) ($output['output_type'] ?? '')) ?: (string) $expectedOutputType;

        $builds = $output['builds'] ?? null;

        if (! is_array($builds) || $builds === []) {
            if (is_array($output['steps'] ?? null) && $output['steps'] !== []) {
                $output['builds'] = [[
                    'title' => $output['title'] ?? 'Job-ready Build',
                    'summary' => $output['summary'] ?? 'A hands-on Build designed from the job description.',
                    'level' => $output['level'] ?? 'beginner',
                    'est_minutes' => $this->minutes((string) ($output['duration'] ?? '60')),
                    'steps' => $output['steps'],
                ]];
            }
        }

        if (is_array($output['builds'] ?? null)) {
            $output['builds'] = array_map(
                fn ($build, $index) => is_array($build)
                    ? $this->normalizeBuild($build, 'Build '.($index + 1).' from the plan.')
                    : $build,
                $output['builds'],
                array_keys($output['builds']),
            );
        }

        if (($outputType === 'path') && (! isset($output['phases']) || ! is_array($output['phases']) || $output['phases'] === [])) {
            $output['phases'] = [[
                'title' => 'Start here',
                'description' => $output['summary'] ?? 'Work through the plan.',
                'build_indexes' => array_keys($output['builds'] ?? []),
            ]];
        }

        return $output;
    }

    /**
     * @param  array<string, mixed>  $build
     * @return array<string, mixed>
     */
    private function normalizeBuild(array $build, string $fallbackSummary): array
    {
        if (! isset($build['summary']) || trim((string) $build['summary']) === '') {
            $build['summary'] = (string) ($build['description'] ?? $fallbackSummary);
        }

        if (! isset($build['level'])) {
            $build['level'] = 'beginner';
        }

        if (! isset($build['est_minutes'])) {
            $build['est_minutes'] = $this->minutes((string) ($build['duration'] ?? '60'));
        }

        if (is_array($build['steps'] ?? null)) {
            $build['steps'] = array_map(
                fn ($step, $index) => is_array($step)
                    ? $this->normalizeStep($step, 'Step '.($index + 1))
                    : $step,
                $build['steps'],
                array_keys($build['steps']),
            );
        }

        return $build;
    }

    /**
     * @param  array<string, mixed>  $step
     * @return array<string, mixed>
     */
    private function normalizeStep(array $step, string $fallbackTitle): array
    {
        if (! isset($step['title']) || trim((string) $step['title']) === '') {
            $step['title'] = $fallbackTitle;
        }

        if (! isset($step['est_minutes'])) {
            $step['est_minutes'] = $this->minutes((string) ($step['duration'] ?? '10'));
        }

        if (is_array($step['blocks'] ?? null) && $step['blocks'] !== []) {
            return $step;
        }

        $teaching = $step['teaching'] ?? null;
        $markdown = [];

        if (is_string($teaching) && trim($teaching) !== '') {
            $markdown[] = trim($teaching);
        } elseif (is_array($teaching)) {
            foreach (['explanation', 'focus'] as $key) {
                if (is_string($teaching[$key] ?? null) && trim($teaching[$key]) !== '') {
                    $markdown[] = trim($teaching[$key]);
                }
            }

            if (is_array($teaching['concepts'] ?? null)) {
                $markdown[] = "Key concepts:\n- ".implode("\n- ", array_map('strval', $teaching['concepts']));
            }
        }

        if (is_array($step['tasks'] ?? null) && $step['tasks'] !== []) {
            $markdown[] = "Tasks:\n- ".implode("\n- ", array_map('strval', $step['tasks']));
        }

        if ($markdown === []) {
            $markdown[] = (string) ($step['description'] ?? $step['title']);
        }

        $checkpoint = $step['checkpoint'] ?? null;
        $prompt = is_array($checkpoint)
            ? ($checkpoint['requirement'] ?? $checkpoint['prompt'] ?? null)
            : (is_string($checkpoint) ? $checkpoint : null);

        $step['blocks'] = [
            ['type' => 'text', 'data' => ['markdown' => implode("\n\n", $markdown)]],
            [
                'type' => 'checkpoint',
                'data' => [
                    'kind' => 'reflect',
                    'prompt' => trim((string) ($prompt ?: 'What did you finish, and what evidence can you share?')),
                    'required' => true,
                ],
            ],
        ];

        return $step;
    }

    private function minutes(string $value): int
    {
        if (preg_match('/\d+/', $value, $matches) !== 1) {
            return 60;
        }

        $minutes = (int) $matches[0];

        if (str_contains(mb_strtolower($value), 'hour')) {
            $minutes *= 60;
        }

        return max(5, min(6000, $minutes));
    }

    private function normalizeOutputType(string $value): string
    {
        return match (mb_strtolower(trim($value))) {
            'build', 'single_build', 'single build', 'single-build' => 'build',
            'playlist', 'play_list', 'play list' => 'playlist',
            'path', 'learning_path', 'learning path', 'learning-path' => 'path',
            default => '',
        };
    }

    /**
     * @return list<array{title: string, description: string, build_indexes: list<int>}>
     */
    private function phases(mixed $phases, int $buildCount): array
    {
        if (! is_array($phases) || $phases === []) {
            throw new InvalidAiOutputException('A Path needs at least one phase.');
        }

        $normalized = [];
        $seen = [];

        foreach (array_slice(array_values($phases), 0, 3) as $phase) {
            if (! is_array($phase)) {
                continue;
            }

            $title = mb_substr(trim((string) ($phase['title'] ?? '')), 0, 160);

            if ($title === '') {
                continue;
            }

            $indexes = collect($phase['build_indexes'] ?? [])
                ->filter(fn ($index): bool => is_int($index) && $index >= 0 && $index < $buildCount)
                ->map(fn (int $index): int => $index)
                ->unique()
                ->values()
                ->all();

            if ($indexes === []) {
                continue;
            }

            foreach ($indexes as $index) {
                $seen[$index] = true;
            }

            $normalized[] = [
                'title' => $title,
                'description' => mb_substr(trim((string) ($phase['description'] ?? '')), 0, 1000),
                'build_indexes' => $indexes,
            ];
        }

        if ($normalized === []) {
            throw new InvalidAiOutputException('A Path needs at least one phase with a Build.');
        }

        $missing = array_values(array_diff(range(0, $buildCount - 1), array_keys($seen)));

        if ($missing !== []) {
            $last = count($normalized) - 1;
            $normalized[$last]['build_indexes'] = array_values(array_unique([...$normalized[$last]['build_indexes'], ...$missing]));
        }

        return $normalized;
    }
}
