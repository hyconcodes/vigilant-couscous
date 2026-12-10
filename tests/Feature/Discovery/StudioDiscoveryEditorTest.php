<?php

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Topic;
use App\Models\User;
use Livewire\Livewire;

it('creates a playlist from the studio', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($mentor);

    Livewire::test('pages::studio.playlists.create')
        ->set('title', 'Starter Pack')
        ->set('summary', 'A small set to begin.')
        ->set('topicId', $topic->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $playlist = Playlist::query()->where('title', 'Starter Pack')->firstOrFail();

    expect($playlist->owner_id)->toBe($mentor->id)
        ->and($playlist->status)->toBe(BuildStatus::Draft);
});

it('adds a published build to a playlist from the editor', function () {
    $playlist = Playlist::factory()->create();
    $build = Build::factory()->published()->create();

    $this->actingAs($playlist->owner);

    Livewire::test('pages::studio.playlists.edit', ['playlist' => $playlist])
        ->set('addBuildId', $build->id)
        ->call('addBuild')
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect($playlist->fresh()->items()->count())->toBe(1)
        ->and($playlist->fresh()->items->first()->itemable_id)->toBe($build->id);
});

it('creates a path from the studio', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($mentor);

    Livewire::test('pages::studio.paths.create')
        ->set('title', 'First Path')
        ->set('summary', 'A guided route.')
        ->set('goal', 'Build something real.')
        ->set('topicId', $topic->id)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $path = Path::query()->where('title', 'First Path')->firstOrFail();

    expect($path->owner_id)->toBe($mentor->id)
        ->and($path->goal)->toBe('Build something real.');
});

it('builds phases and item order in the path editor', function () {
    $path = Path::factory()->create(['summary' => 'Ready.', 'goal' => 'Ready.']);
    $build = Build::factory()->published()->create();

    $this->actingAs($path->owner);

    Livewire::test('pages::studio.paths.edit', ['path' => $path])
        ->call('addPhase')
        ->set('phases.0.title', 'Start here')
        ->set('phases.0.addBuildId', $build->id)
        ->call('addBuild', 0)
        ->call('saveDraft')
        ->assertHasNoErrors();

    $path->refresh()->load('phases.items');

    expect($path->phases)->toHaveCount(1)
        ->and($path->phases[0]->title)->toBe('Start here')
        ->and($path->phases[0]->items)->toHaveCount(1)
        ->and($path->phases[0]->items[0]->itemable_id)->toBe($build->id);
});

it('publishes a complete path from the editor', function () {
    $path = Path::factory()->create(['summary' => 'Ready.', 'goal' => 'Ready.']);
    $build = Build::factory()->published()->create();

    $this->actingAs($path->owner);

    Livewire::test('pages::studio.paths.edit', ['path' => $path])
        ->call('addPhase')
        ->set('phases.0.addBuildId', $build->id)
        ->call('addBuild', 0)
        ->call('publish')
        ->assertHasNoErrors()
        ->assertSet('status', 'pending_review');

    expect($path->fresh()->status)->toBe(BuildStatus::PendingReview);
});
