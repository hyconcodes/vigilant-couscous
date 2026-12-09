<?php

use App\Enums\ShowcaseStatus;
use App\Enums\StepProgressStatus;
use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Showcase;
use App\Models\StepProgress;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function completedBuildFor(User $user): Build
{
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    StepProgress::factory()->create([
        'user_id' => $user->id,
        'step_id' => $step->id,
        'status' => StepProgressStatus::Completed,
        'completed_at' => now(),
    ]);

    return $build;
}

it('redirects to the Build player until every Step is complete', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(1)->create();

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->assertRedirect(route('learn.show', $build));
});

it('opens a draft Showcase for a completed Build', function () {
    $user = User::factory()->subscribed()->create();
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->assertSet('title', $build->title)
        ->assertSet('status', 'draft');

    expect(Showcase::query()->where('user_id', $user->id)->where('build_id', $build->id)->exists())->toBeTrue();
});

it('saves a draft with skills and evidence links', function () {
    $user = User::factory()->subscribed()->create();
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('title', 'My Portfolio Site')
        ->set('summaryFinal', 'I built and shipped a personal portfolio.')
        ->set('skillsText', 'HTML, CSS, HTML')
        ->set('evidenceLinks', [
            ['label' => 'Repository', 'url' => 'https://github.com/example/site'],
            ['label' => 'Missing', 'url' => ''],
        ])
        ->set('visibility', 'public')
        ->call('saveDraft')
        ->assertHasNoErrors();

    $showcase = Showcase::query()->where('user_id', $user->id)->firstOrFail();

    expect($showcase->title)->toBe('My Portfolio Site')
        ->and($showcase->skills)->toBe(['HTML', 'CSS'])
        ->and($showcase->evidence_links)->toHaveCount(1)
        ->and($showcase->visibility)->toBe(Visibility::Public)
        ->and($showcase->status)->toBe(ShowcaseStatus::Draft);
});

it('requires an explicit visibility choice before publishing', function () {
    $user = User::factory()->subscribed()->create();
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('title', 'My Build')
        ->set('summaryFinal', 'A real summary.')
        ->call('publish')
        ->assertHasErrors('visibility');

    expect(Showcase::query()->where('user_id', $user->id)->firstOrFail()->status)->toBe(ShowcaseStatus::Draft);
});

it('publishes a Showcase and redirects to its public page', function () {
    $user = User::factory()->subscribed()->create(['username' => 'ada_builds']);
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('title', 'Portfolio Site')
        ->set('summaryFinal', 'A portfolio built from scratch.')
        ->set('skillsText', 'HTML, CSS')
        ->set('visibility', 'public')
        ->call('publish')
        ->assertHasNoErrors()
        ->assertRedirect(route('portfolio.showcase', [
            'user' => 'ada_builds',
            'showcase' => Showcase::query()->where('user_id', $user->id)->firstOrFail(),
        ]));

    $showcase = Showcase::query()->where('user_id', $user->id)->firstOrFail();

    expect($showcase->status)->toBe(ShowcaseStatus::Published)
        ->and($showcase->published_at)->not->toBeNull();
});

it('rejects an invalid evidence link', function () {
    $user = User::factory()->subscribed()->create();
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('evidenceLinks', [['label' => 'Broken', 'url' => 'not-a-url']])
        ->call('saveDraft')
        ->assertHasErrors('evidenceLinks.0.url');
});

it('uploads Showcase screenshots to R2', function () {
    Storage::fake('r2');

    $user = User::factory()->subscribed()->create();
    $build = completedBuildFor($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('newScreenshots', [UploadedFile::fake()->image('shot.jpg')])
        ->assertHasNoErrors();

    $showcase = Showcase::query()->where('user_id', $user->id)->firstOrFail();

    expect($showcase->screenshots)->toHaveCount(1)
        ->and(Storage::disk('r2')->exists($showcase->screenshots[0]))->toBeTrue();
});

it('opens the Showcase editor after the final Step is marked done', function () {
    $user = User::factory()->subscribed()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();
    $checkpoint = collect($step->blocks)->firstWhere('type', 'checkpoint');

    $this->actingAs($user);

    Livewire::test('pages::learn.show', ['build' => $build])
        ->set('checkpointResponses.'.$checkpoint['id'], 'I finished the Build.')
        ->call('markStepDone')
        ->assertRedirect(route('showcases.edit', $build));
});
