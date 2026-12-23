<?php

use App\Enums\BuildStatus;
use App\Enums\StepProgressStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\StepProgress;
use App\Models\User;
use Livewire\Livewire;

it('lists every content type with learner progress for the superadmin', function () {
    $admin = User::factory()->superadmin()->create();
    $build = Build::factory()->published()->withSteps()->create(['title' => 'Admin Visible Build']);
    $course = Course::factory()->published()->create(['title' => 'Admin Visible Course']);
    $playlist = Playlist::factory()->published()->create(['title' => 'Admin Visible Playlist']);
    $path = Path::factory()->published()->create(['title' => 'Admin Visible Path']);

    $learner = User::factory()->create(['name' => 'Progress Learner']);
    StepProgress::factory()->for($learner)->for($build->steps->first())->create([
        'status' => StepProgressStatus::Completed,
        'completed_at' => now(),
    ]);

    $this->actingAs($admin);

    Livewire::test('pages::admin.content.index')
        ->assertSee('Admin Visible Build')
        ->assertSee('Admin Visible Course')
        ->assertSee('Admin Visible Playlist')
        ->assertSee('Admin Visible Path')
        ->call('toggleExpanded', 'build-'.$build->id)
        ->assertSee('Progress Learner')
        ->assertSee('1 / 2')
        ->assertSee('50%');

    expect($build->id)->toBeInt()
        ->and($course->id)->toBeInt()
        ->and($playlist->id)->toBeInt()
        ->and($path->id)->toBeInt();
});

it('suspends content so learners cannot reach it, then restores it', function () {
    $admin = User::factory()->superadmin()->create();
    $learner = User::factory()->create();
    $build = Build::factory()->published()->withSteps()->create(['title' => 'Suspend Me']);

    $this->actingAs($admin);

    Livewire::test('pages::admin.content.index')
        ->call('toggleSuspended', 'build-'.$build->id)
        ->assertHasNoErrors();

    expect($build->fresh()->status)->toBe(BuildStatus::Suspended);

    $this->actingAs($learner)
        ->get(route('builds.show', $build))
        ->assertNotFound();

    $this->get(route('explore'))
        ->assertOk()
        ->assertDontSee('Suspend Me');

    $this->actingAs($admin)
        ->get(route('builds.show', $build))
        ->assertOk();

    Livewire::test('pages::admin.content.index')
        ->call('toggleSuspended', 'build-'.$build->id)
        ->assertHasNoErrors();

    expect($build->fresh()->status)->toBe(BuildStatus::Published);

    $this->actingAs($learner)
        ->get(route('builds.show', $build))
        ->assertOk();
});

it('suspends courses, playlists and paths as well as builds', function (string $factoryClass) {
    $admin = User::factory()->superadmin()->create();
    $content = $factoryClass::factory()->published()->create();
    $key = strtolower(class_basename($content)).'-'.$content->id;

    $this->actingAs($admin);

    Livewire::test('pages::admin.content.index')
        ->call('toggleSuspended', $key)
        ->assertHasNoErrors();

    expect($content->fresh()->status)->toBe(BuildStatus::Suspended);
})->with([
    Course::class,
    Playlist::class,
    Path::class,
]);

it('forbids learners from the content oversight page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.content.index'))
        ->assertForbidden();
});
