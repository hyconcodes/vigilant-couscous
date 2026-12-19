<?php

use App\Actions\Learning\PinBuild;
use App\Actions\Learning\SaveBuildToPlaylist;
use App\Models\Build;
use App\Models\PersonalPlaylist;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->build = Build::factory()->published()->withSteps(2)->create();
});

it('pins and unpins a build', function () {
    $pin = app(PinBuild::class);

    expect($pin->handle($this->user, $this->build))->toBeTrue()
        ->and($this->user->pinnedBuilds()->count())->toBe(1);

    expect($pin->handle($this->user, $this->build))->toBeFalse()
        ->and($this->user->pinnedBuilds()->count())->toBe(0);
});

it('caps pins at six', function () {
    $pin = app(PinBuild::class);

    foreach (Build::factory()->published()->count(6)->create() as $build) {
        $pin->handle($this->user, $build);
    }

    $extra = Build::factory()->published()->create();

    expect(fn () => $pin->handle($this->user, $extra))
        ->toThrow(ValidationException::class);

    expect($this->user->pinnedBuilds()->count())->toBe(6);
});

it('shows pinned builds with progress on the dashboard', function () {
    app(PinBuild::class)->handle($this->user, $this->build);

    Livewire::actingAs($this->user)
        ->test('pages::me')
        ->assertSee('Pinned')
        ->assertSee($this->build->title)
        ->assertSee('0 / '.$this->build->steps->count());
});

it('saves a build into a new personal playlist', function () {
    $playlist = app(SaveBuildToPlaylist::class)->handle($this->user, $this->build, null, 'Front-end warm-ups');

    expect($playlist->title)->toBe('Front-end warm-ups')
        ->and($playlist->user_id)->toBe($this->user->id)
        ->and($playlist->items()->count())->toBe(1);
});

it('saves a build into an existing playlist without duplicating it', function () {
    $playlist = PersonalPlaylist::query()->create(['user_id' => $this->user->id, 'title' => 'Later']);

    $save = app(SaveBuildToPlaylist::class);

    $save->handle($this->user, $this->build, $playlist->id, null);
    $save->handle($this->user, $this->build, $playlist->id, null);

    expect($playlist->items()->count())->toBe(1);
});

it('refuses another learner playlist', function () {
    $other = User::factory()->create();
    $playlist = PersonalPlaylist::query()->create(['user_id' => $other->id, 'title' => 'Theirs']);

    expect(fn () => app(SaveBuildToPlaylist::class)->handle($this->user, $this->build, $playlist->id, null))
        ->toThrow(ValidationException::class);
});

it('creates a playlist from the dashboard form', function () {
    Livewire::actingAs($this->user)
        ->test('pages::me')
        ->set('playlistTitle', 'Interview prep')
        ->call('createPlaylist')
        ->assertHasNoErrors()
        ->assertSee('Interview prep');

    expect($this->user->personalPlaylists()->pluck('title')->all())->toBe(['Interview prep']);
});

it('opens a personal playlist and removes a build', function () {
    $playlist = app(SaveBuildToPlaylist::class)->handle($this->user, $this->build, null, 'Mine');

    Livewire::actingAs($this->user)
        ->test('pages::playlist', ['personalPlaylist' => $playlist])
        ->assertSee($this->build->title)
        ->call('remove', $this->build->id)
        ->assertSee('Nothing here yet');

    expect($playlist->items()->count())->toBe(0);
});

it('hides another learner playlist', function () {
    $other = User::factory()->create();
    $playlist = PersonalPlaylist::query()->create(['user_id' => $other->id, 'title' => 'Private']);

    $this->actingAs($this->user)
        ->get(route('playlists.personal.show', $playlist))
        ->assertNotFound();
});
