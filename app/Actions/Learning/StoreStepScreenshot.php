<?php

namespace App\Actions\Learning;

use App\Models\Build;
use App\Models\Step;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

final class StoreStepScreenshot
{
    /**
     * @return array{path: string, mime: string, original_name: string, uploaded_at: string}
     */
    public function handle(User $user, Build $build, Step $step, string $blockId, UploadedFile $file): array
    {
        abort_unless(
            $build->accessibleStepsFor($user)->contains('id', $step->id),
            403,
        );

        $block = collect($step->checkpointBlocks())
            ->first(fn (array $block): bool => ($block['id'] ?? null) === $blockId);

        abort_unless($block !== null && ($block['data']['kind'] ?? null) === 'screenshot', 404);

        Validator::make(
            ['screenshot' => $file],
            ['screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:30720']],
        )->validate();

        $progress = $step->progressFor($user);
        $oldPath = $progress?->responses[$blockId]['path'] ?? null;

        $extension = $file->guessExtension() ?: 'webp';
        $path = $file->storeAs(
            'step-evidence/'.$user->id.'/'.$step->id,
            $blockId.'-'.Str::uuid().'.'.$extension,
            'r2',
        );

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('The screenshot could not be stored.');
        }

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $path) {
            try {
                Storage::disk('r2')->delete($oldPath);
            } catch (\Throwable) {
                // A leftover old screenshot is harmless.
            }
        }

        $metadata = [
            'path' => $path,
            'mime' => $file->getMimeType() ?: 'image/webp',
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'uploaded_at' => now()->toIso8601String(),
        ];

        app(SaveStepResponses::class)->handle($user, $step, array_merge(
            $progress?->responses ?? [],
            [$blockId => $metadata],
        ));

        return $metadata;
    }

    public function delete(User $user, Build $build, Step $step, string $blockId): void
    {
        abort_unless(
            $build->accessibleStepsFor($user)->contains('id', $step->id),
            403,
        );

        $progress = $step->progressFor($user);
        $path = $progress?->responses[$blockId]['path'] ?? null;

        if (is_string($path) && $path !== '') {
            try {
                Storage::disk('r2')->delete($path);
            } catch (\Throwable) {
                // The response is still cleared below.
            }
        }

        $responses = $progress?->responses ?? [];
        unset($responses[$blockId]);

        app(SaveStepResponses::class)->handle($user, $step, $responses);
    }
}
