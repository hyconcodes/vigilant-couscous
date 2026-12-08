<?php

use App\Actions\Learning\CompleteStep;
use App\Actions\Learning\SaveStepResponses;
use App\Actions\Learning\StartBuild;
use App\Enums\StepProgressStatus;
use App\Models\Build;
use App\Models\Enrollment;
use App\Models\Step;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

function checkpointFor(Step $step): array
{
    return collect($step->blocks)->firstWhere('type', 'checkpoint');
}

it('starts an enrollment at the first step', function () {
    $user = User::factory()->create();
    $build = Build::factory()->withSteps(2)->create();

    $enrollment = app(StartBuild::class)->handle($user, $build, $build->steps->first());

    expect($enrollment->user_id)->toBe($user->id)
        ->and($enrollment->last_step_id)->toBe($build->steps->first()->id)
        ->and($enrollment->started_at)->not->toBeNull();
});

it('saves checkpoint responses without completing the step', function () {
    $user = User::factory()->create();
    $build = Build::factory()->withSteps()->create();
    $step = $build->steps->first();
    $checkpoint = checkpointFor($step);

    $progress = app(SaveStepResponses::class)->handle($user, $step, [
        $checkpoint['id'] => 'My answer',
    ]);

    expect($progress->responses[$checkpoint['id']])->toBe('My answer')
        ->and($progress->status)->toBe(StepProgressStatus::InProgress);
});

it('completes a step when required checkpoints are answered', function () {
    $user = User::factory()->create();
    $build = Build::factory()->withSteps()->create();
    $step = $build->steps->first();
    $checkpoint = checkpointFor($step);

    app(SaveStepResponses::class)->handle($user, $step, [$checkpoint['id'] => 'I built it.']);
    app(CompleteStep::class)->handle($user, $build, $step);

    $progress = StepProgress::query()->where('user_id', $user->id)->where('step_id', $step->id)->firstOrFail();

    expect($progress->status)->toBe(StepProgressStatus::Completed)
        ->and($progress->completed_at)->not->toBeNull();
});

it('rejects completion when a required checkpoint is empty', function () {
    $user = User::factory()->create();
    $build = Build::factory()->withSteps()->create();
    $step = $build->steps->first();

    expect(fn () => app(CompleteStep::class)->handle($user, $build, $step))
        ->toThrow(ValidationException::class);

    expect(StepProgress::query()->where('user_id', $user->id)->where('step_id', $step->id)->first()?->status)
        ->not->toBe(StepProgressStatus::Completed);
});

it('completes the enrollment when every step is done', function () {
    $user = User::factory()->create();
    $build = Build::factory()->withSteps(2)->create();

    foreach ($build->steps as $step) {
        $checkpoint = checkpointFor($step);
        app(SaveStepResponses::class)->handle($user, $step, [$checkpoint['id'] => 'Done.']);
        app(CompleteStep::class)->handle($user, $build, $step);
    }

    $enrollment = Enrollment::query()->where('user_id', $user->id)->firstOrFail();

    expect($enrollment->completed_at)->not->toBeNull();
});

it('autosaves and completes from the player', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps->first();
    $checkpoint = checkpointFor($step);

    $this->actingAs($user);

    $component = Livewire::test('pages::learn.show', ['build' => $build])
        ->set('checkpointResponses.'.$checkpoint['id'], 'I built the page.')
        ->call('saveResponses')
        ->assertHasNoErrors();

    expect(StepProgress::query()->where('user_id', $user->id)->where('step_id', $step->id)->first()?->responses[$checkpoint['id']])
        ->toBe('I built the page.');

    $component->call('markStepDone')
        ->assertHasNoErrors()
        ->assertRedirect(route('showcases.edit', $build));

    expect(StepProgress::query()->where('user_id', $user->id)->where('step_id', $step->id)->first()?->status)
        ->toBe(StepProgressStatus::Completed);
});

it('shows a checkpoint error from the player when the answer is missing', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps()->create();

    $this->actingAs($user);

    Livewire::test('pages::learn.show', ['build' => $build])
        ->call('markStepDone')
        ->assertHasErrors('checkpoints');
});

it('redirects a guest who tries to mark a step done', function () {
    $build = Build::factory()->published()->withSteps()->create();
    $step = $build->steps->first();
    $checkpoint = checkpointFor($step);

    Livewire::test('pages::learn.show', ['build' => $build])
        ->set('checkpointResponses.'.$checkpoint['id'], 'Answer')
        ->call('markStepDone')
        ->assertRedirect(route('login'));

    expect(StepProgress::query()->count())->toBe(0);
});

it('blocks progress on a locked paid step', function () {
    $user = User::factory()->create();
    $build = Build::factory()->paid()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    $free = Step::factory()->for($build)->create(['position' => 1, 'is_free_preview' => true]);
    $locked = Step::factory()->for($build)->create(['position' => 2, 'is_free_preview' => false]);

    expect(fn () => app(SaveStepResponses::class)->handle($user, $locked, []))
        ->toThrow(HttpException::class);
});
