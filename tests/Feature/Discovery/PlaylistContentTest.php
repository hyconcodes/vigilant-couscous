<?php

use App\Actions\Content\CreatePlaylist;
use App\Actions\Content\PublishPlaylist;
use App\Actions\Content\SavePlaylistDraft;
use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Playlist;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('creates a draft playlist owned by the mentor', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $playlist = app(CreatePlaylist::class)->handle($mentor, [
        'title' => 'Weekend Warmups',
        'summary' => 'Short Builds to keep sharp.',
        'topic_id' => $topic->id,
    ]);

    expect($playlist->status)->toBe(BuildStatus::Draft)
        ->and($playlist->slug)->toBe('weekend-warmups')
        ->and($playlist->owner_id)->toBe($mentor->id);
});

it('orders playlist items and skips duplicates', function () {
    $playlist = Playlist::factory()->create();
    $first = Build::factory()->published()->create();
    $second = Course::factory()->published()->create();

    app(SavePlaylistDraft::class)->handle($playlist, [], [
        ['type' => 'course', 'id' => $second->id],
        ['type' => 'build', 'id' => $first->id],
        ['type' => 'build', 'id' => $first->id],
    ]);

    $playlist->refresh()->load('items');

    expect($playlist->items)->toHaveCount(2)
        ->and($playlist->items[0]->itemable_type)->toBe(Course::class)
        ->and($playlist->items[1]->itemable_type)->toBe(Build::class)
        ->and($playlist->items[1]->position)->toBe(2);
});

it('rejects unpublished content in a playlist', function () {
    $playlist = Playlist::factory()->create();
    $draft = Build::factory()->create();

    expect(fn () => app(SavePlaylistDraft::class)->handle($playlist, [], [
        ['type' => 'build', 'id' => $draft->id],
    ]))->toThrow(InvalidArgumentException::class);
});

it('publishes a complete playlist', function () {
    $playlist = Playlist::factory()->create(['summary' => 'Ready.']);
    $build = Build::factory()->published()->create();

    app(SavePlaylistDraft::class)->handle($playlist, [], [['type' => 'build', 'id' => $build->id]]);
    app(PublishPlaylist::class)->handle($playlist);

    expect($playlist->fresh()->status)->toBe(BuildStatus::Published);
});

it('blocks publishing a paid playlist without a price', function () {
    $playlist = Playlist::factory()->create([
        'summary' => 'Ready.',
        'access' => AccessType::Paid,
    ]);
    $build = Build::factory()->published()->create();

    app(SavePlaylistDraft::class)->handle($playlist, [], [['type' => 'build', 'id' => $build->id]]);

    expect(fn () => app(PublishPlaylist::class)->handle($playlist))
        ->toThrow(ValidationException::class);
});

it('enforces playlist ownership policies', function () {
    $owner = User::factory()->mentor()->create();
    $other = User::factory()->mentor()->create();
    $playlist = Playlist::factory()->for($owner, 'owner')->create();

    expect(Gate::forUser($owner)->allows('update', $playlist))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $playlist))->toBeFalse()
        ->and(Gate::forUser($other)->allows('delete', $playlist))->toBeFalse();
});

it('shows a published playlist and hides a draft', function () {
    $published = Playlist::factory()->published()->create();
    $draft = Playlist::factory()->create();

    $this->get(route('playlists.show', $published))->assertOk()->assertSee($published->title);
    $this->get(route('playlists.show', $draft))->assertNotFound();
});
