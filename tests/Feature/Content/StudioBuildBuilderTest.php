<?php

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('autosaves the builder title and steps', function () {
    $build = Build::factory()->withSteps(1)->create();
    $this->actingAs($build->owner);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->assertSet('title', $build->title)
        ->set('title', 'A better title')
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect($build->fresh()->title)->toBe('A better title');
});

it('adds a step and block from the builder', function () {
    $build = Build::factory()->withSteps(1)->create();
    $this->actingAs($build->owner);

    $component = Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->call('addStep')
        ->call('addBlock', 'callout')
        ->assertHasNoErrors();

    $component->call('saveDraft');

    $build->refresh()->load('steps');

    expect($build->steps->count())->toBe(2);

    $lastBlocks = collect($build->steps->last()->blocks);

    expect($lastBlocks->last()['type'])->toBe('checkpoint')
        ->and($lastBlocks->contains(fn (array $block): bool => $block['type'] === 'callout'))->toBeTrue();
});

it('submits a complete build for review from the builder', function () {
    $build = Build::factory()->withSteps()->create(['summary' => 'Ready.']);
    $this->actingAs($build->owner);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->call('publish')
        ->assertHasNoErrors();

    expect($build->fresh()->status)->toBe(BuildStatus::PendingReview);
});

it('blocks an incomplete build from the builder', function () {
    $build = Build::factory()->create(['summary' => 'Missing steps.']);
    $this->actingAs($build->owner);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->call('publish')
        ->assertSet('status', 'draft');

    expect($build->fresh()->status)->toBe(BuildStatus::Draft);
});

it('autosaves a pass-only build without a price and keeps free-preview Steps', function () {
    $build = Build::factory()->passOnly()->withSteps()->create(['summary' => 'Pass only.']);
    $this->actingAs($build->owner);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->set('title', 'Updated Build')
        ->set('steps.0.is_free_preview', true)
        ->call('saveDraft')
        ->assertHasNoErrors();

    expect($build->fresh()->title)->toBe('Updated Build')
        ->and($build->fresh()->access)->toBe(AccessType::Pass)
        ->and($build->fresh()->steps->first()->is_free_preview)->toBeTrue();
});

it('uploads a cover to the R2 disk', function () {
    Storage::fake('r2');

    $build = Build::factory()->withSteps()->create();
    $this->actingAs($build->owner);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->set('cover', UploadedFile::fake()->image('cover.jpg', 1280, 720))
        ->assertHasNoErrors();

    $path = $build->fresh()->cover_path;

    expect($path)->not->toBeNull();
    Storage::disk('r2')->assertExists($path);
});
