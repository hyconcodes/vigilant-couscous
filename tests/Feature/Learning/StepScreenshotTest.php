<?php

use App\Actions\Learning\CompleteStep;
use App\Actions\Learning\StoreStepScreenshot;
use App\Enums\BlockType;
use App\Enums\CheckpointKind;
use App\Enums\StepProgressStatus;
use App\Models\Build;
use App\Models\Step;
use App\Models\User;
use App\Support\Content\BlockSchema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * @return array{0: Build, 1: Step, 2: string}
 */
function buildWithScreenshotCheckpoint(): array
{
    $build = Build::factory()->published()->create();

    $text = BlockSchema::blank(BlockType::Text);
    $text['data']['markdown'] = 'Build the form, then screenshot the result.';

    $checkpoint = BlockSchema::blank(BlockType::Checkpoint);
    $checkpoint['data'] = [
        'kind' => CheckpointKind::Screenshot->value,
        'prompt' => 'Upload a screenshot of your finished form',
        'required' => true,
    ];

    $step = Step::factory()->for($build)->create([
        'position' => 1,
        'blocks' => [$text, $checkpoint],
    ]);

    return [$build->refresh(), $step, $checkpoint['id']];
}

it('stores a learner screenshot on R2 and keeps only metadata in the response', function () {
    Storage::fake('r2');

    [$build, $step, $blockId] = buildWithScreenshotCheckpoint();
    $user = User::factory()->create();

    $metadata = app(StoreStepScreenshot::class)->handle(
        $user,
        $build,
        $step,
        $blockId,
        UploadedFile::fake()->image('result.png'),
    );

    $progress = $step->progressFor($user);

    expect(Storage::disk('r2')->exists($metadata['path']))->toBeTrue()
        ->and($progress->responses[$blockId]['path'])->toBe($metadata['path'])
        ->and($progress->responses[$blockId]['mime'])->toBe('image/png')
        ->and($progress->responses[$blockId])->not->toHaveKey('file');
});

it('blocks Step completion until a required screenshot is uploaded', function () {
    Storage::fake('r2');

    [$build, $step, $blockId] = buildWithScreenshotCheckpoint();
    $user = User::factory()->create();

    expect(fn () => app(CompleteStep::class)->handle($user, $build, $step))
        ->toThrow(ValidationException::class);

    app(StoreStepScreenshot::class)->handle($user, $build, $step, $blockId, UploadedFile::fake()->image('result.png'));

    $progress = app(CompleteStep::class)->handle($user, $build, $step);

    expect($progress->status)->toBe(StepProgressStatus::Completed);
});

it('serves a screenshot only to its learner and a superadmin', function () {
    Storage::fake('r2');

    [$build, $step, $blockId] = buildWithScreenshotCheckpoint();
    $learner = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->superadmin()->create();

    app(StoreStepScreenshot::class)->handle($learner, $build, $step, $blockId, UploadedFile::fake()->image('result.png'));

    $url = route('learn.evidence', ['build' => $build, 'step' => $step, 'block' => $blockId]);

    $this->actingAs($learner)->get($url)->assertOk();
    $this->actingAs($other)->get($url)->assertNotFound();
    $this->actingAs($admin)->get($url)->assertNotFound();
    $this->actingAs($admin)->get($url.'?user='.$learner->id)->assertOk();
});

it('uploads a screenshot from the learning player', function () {
    Storage::fake('r2');

    [$build, $step, $blockId] = buildWithScreenshotCheckpoint();
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::learn.show', ['build' => $build])
        ->set('screenshotUploads.'.$blockId, UploadedFile::fake()->image('shot.png'))
        ->assertHasNoErrors();

    expect(Storage::disk('r2')->allFiles())->toHaveCount(1)
        ->and($step->progressFor($user)->responses[$blockId]['path'])->not->toBe('');
});

it('rejects screenshots over 30 MB', function () {
    Storage::fake('r2');

    [$build, $step, $blockId] = buildWithScreenshotCheckpoint();
    $user = User::factory()->create();

    expect(fn () => app(StoreStepScreenshot::class)->handle(
        $user,
        $build,
        $step,
        $blockId,
        UploadedFile::fake()->image('huge.png')->size(30721),
    ))->toThrow(ValidationException::class);
});
