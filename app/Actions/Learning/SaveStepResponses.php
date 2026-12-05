<?php

namespace App\Actions\Learning;

use App\Enums\StepProgressStatus;
use App\Models\Step;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Support\Arr;

final class SaveStepResponses
{
    /**
     * @param  array<string, mixed>  $responses
     */
    public function handle(User $user, Step $step, array $responses): StepProgress
    {
        abort_unless(
            $step->build->accessibleStepsFor($user)->contains('id', $step->id),
            403,
        );

        $checkpointIds = $step->checkpointBlocks()->pluck('id')->all();

        $clean = collect(Arr::only($responses, $checkpointIds))
            ->map(fn ($value) => is_bool($value) ? $value : trim((string) $value))
            ->all();

        $progress = StepProgress::query()->firstOrCreate(
            ['user_id' => $user->id, 'step_id' => $step->id],
            ['status' => StepProgressStatus::InProgress, 'responses' => []],
        );

        $progress->forceFill(['responses' => $clean])->save();

        return $progress->refresh();
    }
}
