<?php

namespace App\Actions\Learning;

use App\Actions\Community\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\StepProgressStatus;
use App\Models\Build;
use App\Models\Step;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CompleteStep
{
    public function __construct(
        private readonly StartBuild $startBuild,
        private readonly RecordActivity $activity,
    ) {}

    public function handle(User $user, Build $build, Step $step): StepProgress
    {
        abort_unless(
            $build->accessibleStepsFor($user)->contains('id', $step->id),
            403,
        );

        return DB::transaction(function () use ($user, $build, $step): StepProgress {
            $progress = StepProgress::query()->firstOrCreate(
                ['user_id' => $user->id, 'step_id' => $step->id],
                ['status' => StepProgressStatus::InProgress, 'responses' => []],
            );

            $responses = $progress->responses ?? [];
            $missing = [];

            foreach ($step->checkpointBlocks() as $block) {
                if (! (bool) ($block['data']['required'] ?? false)) {
                    continue;
                }

                $value = $responses[$block['id']] ?? null;
                $kind = $block['data']['kind'] ?? 'reflect';

                $answered = match ($kind) {
                    'confirm' => $value === true,
                    'link' => is_string($value) && filter_var($value, FILTER_VALIDATE_URL) !== false,
                    'screenshot' => is_array($value) && trim((string) ($value['path'] ?? '')) !== '',
                    default => is_string($value) && trim($value) !== '',
                };

                if (! $answered) {
                    $missing[] = $block['data']['prompt'] ?? 'Answer the required Checkpoint.';
                }
            }

            if ($missing !== []) {
                throw ValidationException::withMessages(['checkpoints' => $missing]);
            }

            $progress->forceFill([
                'status' => StepProgressStatus::Completed,
                'completed_at' => now(),
            ])->save();

            $enrollment = $this->startBuild->handle($user, $build, $step);
            $next = $build->accessibleStepsFor($user)
                ->first(fn (Step $candidate): bool => $candidate->position > $step->position);

            $enrollment->forceFill([
                'last_step_id' => $next?->id ?? $step->id,
            ])->save();

            $completedIds = $build->completedStepIdsFor($user);

            if ($build->steps->every(fn (Step $candidate): bool => in_array($candidate->id, $completedIds, true))) {
                $enrollment->completed_at = now();
                $enrollment->save();
                $this->activity->handle($user, ActivityType::BuildCompleted, $build);
            }

            $enrollment->touch();

            return $progress->refresh();
        });
    }
}
