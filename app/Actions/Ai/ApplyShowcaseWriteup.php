<?php

namespace App\Actions\Ai;

use App\Models\Showcase;

final class ApplyShowcaseWriteup
{
    /**
     * @param  array{summary: string, skills: list<string>, challenges: string}  $output
     */
    public function handle(Showcase $showcase, array $output): Showcase
    {
        $showcase->forceFill([
            'summary_ai' => $output['summary'],
            'summary_final' => trim((string) $showcase->summary_final) !== '' ? $showcase->summary_final : $output['summary'],
            'skills' => ! empty($showcase->skills) ? $showcase->skills : $output['skills'],
            'challenges' => trim((string) $showcase->challenges) !== '' ? $showcase->challenges : $output['challenges'],
        ])->save();

        return $showcase->refresh();
    }
}
