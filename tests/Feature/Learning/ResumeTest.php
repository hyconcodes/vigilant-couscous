<?php

use App\Actions\Learning\CompleteStep;
use App\Actions\Learning\SaveStepResponses;
use App\Models\Build;
use App\Models\Enrollment;
use App\Models\User;

it('resumes at the next incomplete step on the learning home', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(2)->create();
    $first = $build->steps->first();
    $checkpoint = collect($first->blocks)->firstWhere('type', 'checkpoint');

    app(SaveStepResponses::class)->handle($user, $first, [$checkpoint['id'] => 'Done.']);
    app(CompleteStep::class)->handle($user, $build, $first);

    $this->actingAs($user)
        ->get('/me')
        ->assertOk()
        ->assertSee('Continue learning')
        ->assertSee($build->steps->last()->title);
});

it('shows continue on the build page for an enrolled learner', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(2)->create();
    $first = $build->steps->first();
    $checkpoint = collect($first->blocks)->firstWhere('type', 'checkpoint');

    app(SaveStepResponses::class)->handle($user, $first, [$checkpoint['id'] => 'Done.']);
    app(CompleteStep::class)->handle($user, $build, $first);

    $this->actingAs($user)
        ->get(route('builds.show', $build))
        ->assertOk()
        ->assertSee('Continue')
        ->assertSee('1 of 2 Steps done');
});

it('creates an enrollment when opening the player', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps()->create();

    $this->actingAs($user)
        ->get(route('learn.show', $build))
        ->assertOk();

    expect(Enrollment::query()->where('user_id', $user->id)->exists())->toBeTrue();
});
