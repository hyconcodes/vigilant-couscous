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
        $kinds = $step->checkpointBlocks()
            ->filter(fn (array $block): bool => is_string($block['id'] ?? null))
            ->mapWithKeys(fn (array $block): array => [$block['id'] => $block['data']['kind'] ?? 'reflect'])
            ->all();

        $clean = collect(Arr::only($responses, $checkpointIds))
            ->map(function ($value, string $id) use ($kinds) {
                if (($kinds[$id] ?? null) === 'screenshot') {
                    if (! is_array($value)) {
                        return null;
                    }

                    $path = trim((string) ($value['path'] ?? ''));

                    if ($path === '') {
                        return null;
                    }

                    return [
                        'path' => $path,
                        'mime' => (string) ($value['mime'] ?? 'image/webp'),
                        'original_name' => mb_substr((string) ($value['original_name'] ?? ''), 0, 255),
                        'uploaded_at' => (string) ($value['uploaded_at'] ?? now()->toIso8601String()),
                    ];
                }

                return is_bool($value) ? $value : trim((string) $value);
            })
            ->reject(fn ($value): bool => $value === null)
            ->all();

        $progress = StepProgress::query()->firstOrCreate(
            ['user_id' => $user->id, 'step_id' => $step->id],
            ['status' => StepProgressStatus::InProgress, 'responses' => []],
        );

        $progress->forceFill(['responses' => $clean])->save();

        return $progress->refresh();
    }
}
