<?php

use App\Actions\Content\CreateBuild;
use App\Actions\Content\PublishBuild;
use App\Actions\Content\SaveBuildDraft;
use App\Enums\AccessType;
use App\Enums\BlockType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Step;
use App\Models\Topic;
use App\Models\User;
use App\Support\Content\BlockSchema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('creates a draft build with a unique slug', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $build = app(CreateBuild::class)->handle($mentor, [
        'title' => 'HTML Basics',
        'summary' => 'Start with the page.',
        'topic_id' => $topic->id,
    ]);

    expect($build->status)->toBe(BuildStatus::Draft)
        ->and($build->slug)->toBe('html-basics')
        ->and($build->owner_id)->toBe($mentor->id)
        ->and($build->origin->value)->toBe('mentor');
});

it('saves steps and blocks in order', function () {
    $build = Build::factory()->create();

    $text = BlockSchema::blank(BlockType::Text);
    $text['data']['markdown'] = 'First step text.';
    $checkpoint = BlockSchema::blank(BlockType::Checkpoint);

    app(SaveBuildDraft::class)->handle($build, ['title' => 'Updated title'], [
        ['title' => 'One', 'est_minutes' => 5, 'is_free_preview' => true, 'blocks' => [$text, $checkpoint]],
        ['title' => 'Two', 'est_minutes' => 8, 'blocks' => [BlockSchema::blank(BlockType::Text), BlockSchema::blank(BlockType::Checkpoint)]],
    ]);

    $build->refresh()->load('steps');

    expect($build->title)->toBe('Updated title')
        ->and($build->steps)->toHaveCount(2)
        ->and($build->steps[0]->title)->toBe('One')
        ->and($build->steps[0]->is_free_preview)->toBeTrue()
        ->and($build->steps[1]->position)->toBe(2)
        ->and($build->steps[0]->blocks[0]['type'])->toBe('text');
});

it('publishes a complete build', function () {
    $build = Build::factory()->withSteps()->create(['summary' => 'Complete.']);

    app(PublishBuild::class)->handle($build);

    $build->refresh();

    expect($build->status)->toBe(BuildStatus::Published)
        ->and($build->published_at)->not->toBeNull();
});

it('blocks publishing a build without a required checkpoint', function () {
    $build = Build::factory()->create(['summary' => 'Needs work.']);

    Step::factory()->for($build)->create([
        'position' => 1,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    expect(fn () => app(PublishBuild::class)->handle($build))
        ->toThrow(ValidationException::class);
});

it('blocks publishing a paid build without a price', function () {
    $build = Build::factory()->withSteps()->create([
        'summary' => 'Paid.',
        'access' => AccessType::Paid,
    ]);

    expect(fn () => app(PublishBuild::class)->handle($build))
        ->toThrow(ValidationException::class);
});

it('enforces build ownership policies', function () {
    $owner = User::factory()->mentor()->create();
    $otherMentor = User::factory()->mentor()->create();
    $learner = User::factory()->create();
    $build = Build::factory()->for($owner, 'owner')->create();

    expect(Gate::forUser($owner)->allows('update', $build))->toBeTrue()
        ->and(Gate::forUser($otherMentor)->allows('update', $build))->toBeFalse()
        ->and(Gate::forUser($otherMentor)->allows('create', Build::class))->toBeTrue()
        ->and(Gate::forUser($learner)->allows('create', Build::class))->toBeFalse();
});

it('shows published builds and hides drafts', function () {
    $published = Build::factory()->published()->withSteps()->create();
    $draft = Build::factory()->create();

    $this->get(route('builds.show', $published))->assertOk()->assertSee($published->title);
    $this->get(route('builds.show', $draft))->assertNotFound();
});

it('does not expose paid step content on the public detail page', function () {
    $build = Build::factory()->paid()->create([
        'summary' => 'Paid build.',
        'status' => BuildStatus::Published,
        'published_at' => now(),
    ]);

    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'Preview step',
        'is_free_preview' => true,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    Step::factory()->for($build)->create([
        'position' => 2,
        'title' => 'Locked step',
        'is_free_preview' => false,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    $this->get(route('builds.show', $build))
        ->assertOk()
        ->assertSee('Preview step')
        ->assertSee('Locked step')
        ->assertSee('Locked');
});
