<?php

namespace App\Ai\Validators;

use App\Ai\InvalidAiOutputException;

final class ShowcaseWriteupValidator
{
    /**
     * @param  array<string, mixed>  $output
     * @return array{summary: string, skills: list<string>, challenges: string}
     */
    public function validate(array $output): array
    {
        $summary = mb_substr(trim((string) ($output['summary'] ?? '')), 0, 10000);
        $skills = $output['skills'] ?? [];
        $challenges = mb_substr(trim((string) ($output['challenges'] ?? '')), 0, 20000);

        if ($summary === '') {
            throw new InvalidAiOutputException('The write-up needs a summary.');
        }

        if (! is_array($skills)) {
            throw new InvalidAiOutputException('The write-up skills are invalid.');
        }

        $skills = collect($skills)
            ->filter(fn ($skill): bool => is_string($skill) && trim($skill) !== '')
            ->map(fn (string $skill): string => trim($skill))
            ->unique()
            ->take(12)
            ->values()
            ->all();

        if ($skills === []) {
            throw new InvalidAiOutputException('The write-up needs at least one evidenced skill.');
        }

        return [
            'summary' => $summary,
            'skills' => $skills,
            'challenges' => $challenges,
        ];
    }
}
