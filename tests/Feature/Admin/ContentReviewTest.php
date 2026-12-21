<?php

use App\Actions\Content\PublishBuild;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\User;
use Livewire\Livewire;

it('sends mentor content to review and lets the superadmin approve it', function () {
    $mentor = User::factory()->mentor()->create();
    $admin = User::factory()->superadmin()->create();
    $build = Build::factory()->for($mentor, 'owner')->withSteps()->create(['summary' => 'Ready.']);

    $this->actingAs($mentor);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->call('publish')
        ->assertHasNoErrors();

    expect($build->fresh()->status)->toBe(BuildStatus::PendingReview);

    $this->actingAs($admin);

    Livewire::test('pages::admin.reviews.index')
        ->assertSee($build->title)
        ->set('notes.build-'.$build->id, 'Approved for launch.')
        ->call('approve', 'build-'.$build->id)
        ->assertHasNoErrors();

    $build->refresh();

    expect($build->status)->toBe(BuildStatus::Published)
        ->and($build->reviewed_by)->toBe($admin->id)
        ->and($build->review_note)->toBe('Approved for launch.');
});

it('declines mentor content with a note and keeps it private', function () {
    $mentor = User::factory()->mentor()->create();
    $admin = User::factory()->superadmin()->create();
    $build = Build::factory()->for($mentor, 'owner')->withSteps()->create(['summary' => 'Ready.']);

    $this->actingAs($mentor);

    Livewire::test('pages::studio.builds.edit', ['build' => $build])
        ->call('publish');

    $this->actingAs($admin);

    Livewire::test('pages::admin.reviews.index')
        ->set('notes.build-'.$build->id, 'Add a clearer final Checkpoint.')
        ->call('decline', 'build-'.$build->id)
        ->assertHasNoErrors();

    $build->refresh();

    expect($build->status)->toBe(BuildStatus::Declined)
        ->and($build->review_note)->toBe('Add a clearer final Checkpoint.');

    $this->actingAs(User::factory()->create())
        ->get(route('builds.show', $build))
        ->assertNotFound();
});

it('bans a mentor account and hides their content', function () {
    $mentor = User::factory()->mentor()->create();
    $admin = User::factory()->superadmin()->create();
    $published = Build::factory()->for($mentor, 'owner')->published()->create(['title' => 'Published Mentor Build']);
    $pending = Build::factory()->for($mentor, 'owner')->withSteps()->create(['summary' => 'Pending.']);

    $this->actingAs($mentor);

    Livewire::test('pages::studio.builds.edit', ['build' => $pending])
        ->call('publish');

    $this->actingAs($admin);

    Livewire::test('pages::admin.reviews.index')
        ->call('banOwner', 'build-'.$pending->id)
        ->assertHasNoErrors();

    expect($mentor->fresh()->banned_at)->not->toBeNull()
        ->and($published->fresh()->status)->toBe(BuildStatus::Unpublished)
        ->and($pending->fresh()->status)->toBe(BuildStatus::Declined);

    $this->actingAs($mentor->fresh())
        ->get(route('me'))
        ->assertRedirect(route('login'));
});

it('lets a superadmin publish directly', function () {
    $admin = User::factory()->superadmin()->create();
    $build = Build::factory()->withSteps()->create(['summary' => 'Ready.']);

    $build = app(PublishBuild::class)->handle($build, $admin);

    expect($build->status)->toBe(BuildStatus::Published);
});

it('adds a password visibility toggle to auth and settings password fields', function () {
    Livewire::test('pages::auth.login')
        ->call('showEmail')
        ->assertSee('data-password-toggle="password"', false);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('data-password-toggle="current_password"', false)
        ->assertSee('data-password-toggle="new_password"', false);
});
