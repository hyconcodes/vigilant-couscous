<?php

namespace App\Actions\Ai;

use App\Models\Step;
use App\Support\Content\BlockSchema;

final class ApplyStepBlocks
{
    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    public function handle(Step $step, array $blocks): Step
    {
        $step->forceFill([
            'blocks' => BlockSchema::normalize($blocks),
        ])->save();

        return $step->refresh();
    }
}
