<?php

use App\Actions\Community\RecordActivity;
use App\Actions\Community\ToggleFollow;
use App\Actions\Learning\CompleteStep;
use App\Actions\Learning\SaveStepResponses;
use App\Actions\Showcases\PublishShowcase;
use App\Enums\ActivityType;
use App\Enums\BuildOrigin;
use App\Enums\StepProgressStatus;
use App\Enums\Visibility;
use App\Models\Activity;
use App\Models\Build;
use App\Models\Showcase;
use App\Models\StepProgress;
use App\Models\User;
use App\Support\Community\CommunityFeed;
use Livewire\Livewire;

it('follows and unfollows another user', function () {
    $follower = User::factory()->subscribed()->create();
    $following = User::factory()->subscribed()->create();

    $toggle = app(ToggleFollow::class);

    expect($toggle->handle($follower, $following))->toBeTrue()
        ->and($follower->fresh()->isFollowing($following))->toBeTrue()
        ->and($following->followers()->count())->toBe(1);

    expect($toggle->handle($follower, $following))->toBeFalse()
        ->and($follower->fresh()->isFollowing($following))->toBeFalse();
});

it('prevents following yourself', function () {
    $user = User::factory()->subscribed()->create();

    expect(fn () => app(ToggleFollow::class)->handle($user, $user))
        ->toThrow(InvalidArgumentException::class);
});

it('shows a follow button and updates the count', function () {
    $viewer = User::factory()->subscribed()->create();
    $following = User::factory()->subscribed()->create();
    $this->actingAs($viewer);

    Livewire::test('follow-button', ['user' => $following])
        ->assertSet('following', false)
        ->assertSet('followers', 0)
        ->call('toggle')
        ->assertHasNoErrors()
        ->assertSet('following', true)
        ->assertSet('followers', 1);
});

it('builds a feed from followed users and hides private activity', function () {
    $viewer = User::factory()->subscribed()->create();
    $followed = User::factory()->subscribed()->create();
    $other = User::factory()->subscribed()->create();

    app(ToggleFollow::class)->handle($viewer, $followed);

    $publicBuild = Build::factory()->published()->create();
    app(RecordActivity::class)->handle($followed, ActivityType::BuildCompleted, $publicBuild);

    $privateBuild = Build::factory()->for($followed, 'owner')->create([
        'origin' => BuildOrigin::AiLearner,
        'visibility' => Visibility::Private,
    ]);
    app(RecordActivity::class)->handle($followed, ActivityType::BuildCompleted, $privateBuild);

    $publicShowcase = Showcase::factory()->for($followed)->create(['build_id' => $build = Build::factory()->published()->create()->id]);
    app(RecordActivity::class)->handle($followed, ActivityType::ShowcasePublished, $publicShowcase);

    $unlisted = Showcase::factory()->for($followed)->unlisted()->create([
        'build_id' => Build::factory()->published()->create()->id,
    ]);
    app(RecordActivity::class)->handle($followed, ActivityType::ShowcasePublished, $unlisted);

    $otherBuild = Build::factory()->published()->create();
    app(RecordActivity::class)->handle($other, ActivityType::BuildCompleted, $otherBuild);

    $feed = app(CommunityFeed::class)->for($viewer);

    expect($feed)->toHaveCount(2)
        ->and($feed->pluck('user_id')->unique()->all())->toBe([$followed->id]);
});

it('records activity when a build is completed', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();
    $checkpoint = collect($step->blocks)->firstWhere('type', 'checkpoint');

    app(SaveStepResponses::class)->handle($user, $step, [
        $checkpoint['id'] => 'I finished it.',
    ]);

    app(CompleteStep::class)->handle($user, $build, $step);

    expect(Activity::query()->where('user_id', $user->id)->where('type', ActivityType::BuildCompleted->value)->exists())->toBeTrue();
});

it('records activity when a showcase is published', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    StepProgress::factory()->create([
        'user_id' => $user->id,
        'step_id' => $step->id,
        'status' => StepProgressStatus::Completed,
        'completed_at' => now(),
    ]);

    $showcase = Showcase::factory()->draft()->for($user)->create([
        'build_id' => $build->id,
        'title' => 'My Finished Showcase',
        'summary_final' => 'A real summary.',
        'visibility' => Visibility::Public,
    ]);

    app(PublishShowcase::class)->handle($showcase);

    expect(Activity::query()->where('user_id', $user->id)->where('type', ActivityType::ShowcasePublished->value)->exists())->toBeTrue();
});
