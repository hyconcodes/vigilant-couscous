<?php

namespace App\Ai;

use App\Models\Showcase;
use App\Models\StepProgress;

final class ShowcaseWriteupContext
{
    /**
     * @return array<string, mixed>
     */
    public function for(Showcase $showcase): array
    {
        $showcase->loadMissing('build.steps');
        $user = $showcase->user;
        $steps = [];

        foreach ($showcase->build?->steps ?? [] as $step) {
            /** @var StepProgress|null $progress */
            $progress = $step->progressFor($user);
            $responses = [];

            foreach ($step->checkpointBlocks() as $block) {
                $blockId = $block['id'] ?? null;
                $answer = is_string($blockId) ? ($progress?->responses[$blockId] ?? null) : null;

                if (is_string($answer) && trim($answer) !== '') {
                    $responses[] = [
                        'prompt' => $block['data']['prompt'] ?? 'Reflection',
                        'answer' => $answer,
                    ];
                }
            }

            if ($responses !== []) {
                $steps[] = [
                    'title' => $step->title,
                    'responses' => $responses,
                ];
            }
        }

        return [
            'learner' => $user->name,
            'build_title' => $showcase->build?->title,
            'build_summary' => $showcase->build?->summary,
            'steps' => $steps,
            'evidence_links' => $showcase->evidence_links ?? [],
        ];
    }
}
