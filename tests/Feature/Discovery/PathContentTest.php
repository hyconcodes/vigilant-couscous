<?php

use App\Actions\Content\CreatePath;
use App\Actions\Content\PublishPath;
use App\Actions\Content\SavePathDraft;
use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Level;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\PathPhase;
use App\Models\Playlist;
use App\Models\Topic;
use App\Models\User;
use App\Support\Discovery\PathProgress;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('creates a draft path owned by the mentor', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $path = app(CreatePath::class)->handle($mentor, [
        'title' => 'Become a Frontend Developer',
        'summary' => 'A guided route from first Build to portfolio.',
        'goal' => 'Ship three portfolio projects.',
        'topic_id' => $topic->id,
        'level' => Level::Beginner->value,
    ]);

    expect($path->status)->toBe(BuildStatus::Draft)
        ->and($path->slug)->toBe('become-a-frontend-developer')
        ->and($path->owner_id)->toBe($mentor->id)
        ->and($path->topic_id)->toBe($topic->id)
        ->and($path->goal)->toBe('Ship three portfolio projects.');
});

it('saves phases with ordered published items and why lines', function () {
    $mentor = User::factory()->mentor()->create();
    $path = Path::factory()->for($mentor, 'owner')->create();
    $build = Build::factory()->published()->create();
    $course = Course::factory()->published()->create();
    $playlist = Playlist::factory()->published()->create();

    app(SavePathDraft::class)->handle($path, [], [
        [
            'title' => 'Foundations',
            'description' => 'Start here.',
            'items' => [
                ['type' => 'build', 'id' => $build->id, 'why' => 'Learn by doing.'],
                ['type' => 'course', 'id' => $course->id],
            ],
        ],
        [
            'title' => 'Go deeper',
            'items' => [
                ['type' => 'playlist', 'id' => $playlist->id, 'why' => 'Keep momentum.'],
            ],
        ],
    ]);

    $path->refresh()->load('phases.items');

    expect($path->phases)->toHaveCount(2)
        ->and($path->phases[0]->title)->toBe('Foundations')
        ->and($path->phases[0]->items->pluck('itemable_type')->all())->toBe([Build::class, Course::class])
        ->and($path->phases[0]->items[0]->why)->toBe('Learn by doing.')
        ->and($path->phases[0]->items[0]->position)->toBe(1)
        ->and($path->phases[1]->items->first()->itemable_type)->toBe(Playlist::class);
});

it('removes phases and items that are dropped from the editor', function () {
    $path = Path::factory()->create();
    $build = Build::factory()->published()->create();
    $phase = PathPhase::factory()->for($path)->create();
    PathItem::factory()->for($phase, 'phase')->create([
        'itemable_type' => Build::class,
        'itemable_id' => $build->id,
    ]);

    app(SavePathDraft::class)->handle($path, [], [
        ['title' => 'Only phase', 'items' => []],
    ]);

    $path->refresh()->load('phases');

    expect($path->phases)->toHaveCount(1)
        ->and($path->phases->first()->items()->count())->toBe(0);
});

it('rejects unpublished content in a path', function () {
    $path = Path::factory()->create();
    $draft = Build::factory()->create();

    expect(fn () => app(SavePathDraft::class)->handle($path, [], [
        ['title' => 'Phase', 'items' => [['type' => 'build', 'id' => $draft->id]]],
    ]))->toThrow(InvalidArgumentException::class);
});

it('publishes a complete path', function () {
    $path = Path::factory()->create([
        'summary' => 'Ready.',
        'goal' => 'Ready.',
    ]);
    $build = Build::factory()->published()->create();

    app(SavePathDraft::class)->handle($path, [], [
        ['title' => 'Phase', 'items' => [['type' => 'build', 'id' => $build->id]]],
    ]);

    app(PublishPath::class)->handle($path);

    expect($path->fresh()->status)->toBe(BuildStatus::Published);
});

it('blocks publishing a paid path without a price', function () {
    $path = Path::factory()->create([
        'summary' => 'Ready.',
        'goal' => 'Ready.',
        'access' => AccessType::Paid,
    ]);
    $build = Build::factory()->published()->create();

    app(SavePathDraft::class)->handle($path, [], [
        ['title' => 'Phase', 'items' => [['type' => 'build', 'id' => $build->id]]],
    ]);

    expect(fn () => app(PublishPath::class)->handle($path))
        ->toThrow(ValidationException::class);
});

it('enforces path ownership policies', function () {
    $owner = User::factory()->mentor()->create();
    $other = User::factory()->mentor()->create();
    $path = Path::factory()->for($owner, 'owner')->create();

    expect(Gate::forUser($owner)->allows('update', $path))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $path))->toBeFalse()
        ->and(Gate::forUser($other)->allows('publish', $path))->toBeFalse();
});

it('shows a published path and hides a draft', function () {
    $published = Path::factory()->published()->create();
    $draft = Path::factory()->create();

    $this->get(route('paths.show', $published))->assertOk()->assertSee($published->title);
    $this->get(route('paths.show', $draft))->assertNotFound();
});

it('shows Start here only on the Zero Path', function () {
    $zero = Path::factory()->published()->create(['slug' => Path::ZERO_SLUG]);
    $normal = Path::factory()->published()->create();

    $this->get(route('paths.show', $zero))->assertOk()->assertSee('Start here');
    $this->get(route('paths.show', $normal))->assertOk()->assertDontSee('Start here');
});

it('reports path progress and the next item', function () {
    $path = Path::factory()->create();
    $phase = PathPhase::factory()->for($path)->create();
    $build = Build::factory()->published()->create();
    PathItem::factory()->for($phase, 'phase')->create([
        'itemable_type' => Build::class,
        'itemable_id' => $build->id,
    ]);

    $path->load('phases.items.itemable');
    $progress = app(PathProgress::class)->for($path, User::factory()->create());

    expect($progress['total'])->toBe(1)
        ->and($progress['done'])->toBe(0)
        ->and($progress['percent'])->toBe(0)
        ->and($progress['next'])->not->toBeNull();
});
