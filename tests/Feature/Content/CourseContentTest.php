<?php

use App\Actions\Content\CreateCourse;
use App\Actions\Content\PublishCourse;
use App\Actions\Content\SaveCourseDraft;
use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('creates a draft course', function () {
    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $course = app(CreateCourse::class)->handle($mentor, [
        'title' => 'Frontend Foundations',
        'summary' => 'Start here.',
        'topic_id' => $topic->id,
    ]);

    expect($course->status)->toBe(BuildStatus::Draft)
        ->and($course->slug)->toBe('frontend-foundations')
        ->and($course->owner_id)->toBe($mentor->id);
});

it('orders builds in a course', function () {
    $course = Course::factory()->create();
    $first = Build::factory()->published()->create();
    $second = Build::factory()->published()->create();

    app(SaveCourseDraft::class)->handle($course, [], [$second->id, $first->id]);

    $course->refresh()->load('items');

    expect($course->items->pluck('build_id')->all())->toBe([$second->id, $first->id])
        ->and($course->items[0]->position)->toBe(1);
});

it('publishes a complete course', function () {
    $course = Course::factory()->create(['summary' => 'Complete.']);
    $build = Build::factory()->published()->create();
    app(SaveCourseDraft::class)->handle($course, [], [$build->id]);

    app(PublishCourse::class)->handle($course);

    expect($course->fresh()->status)->toBe(BuildStatus::Published);
});

it('blocks publishing a course with a draft build', function () {
    $course = Course::factory()->create(['summary' => 'Complete.']);
    $build = Build::factory()->create();
    app(SaveCourseDraft::class)->handle($course, [], [$build->id]);

    expect(fn () => app(PublishCourse::class)->handle($course))
        ->toThrow(ValidationException::class);
});

it('publishes a pass-only course without a price', function () {
    $course = Course::factory()->create([
        'summary' => 'Complete.',
        'access' => AccessType::Pass,
    ]);
    $build = Build::factory()->published()->create();
    app(SaveCourseDraft::class)->handle($course, [], [$build->id]);

    app(PublishCourse::class)->handle($course);

    expect($course->fresh()->status)->toBe(BuildStatus::Published);
});

it('enforces course ownership policies', function () {
    $owner = User::factory()->mentor()->create();
    $other = User::factory()->mentor()->create();
    $course = Course::factory()->for($owner, 'owner')->create();

    expect(Gate::forUser($owner)->allows('update', $course))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $course))->toBeFalse();
});

it('shows a published course and hides a draft', function () {
    $published = Course::factory()->published()->create();
    $draft = Course::factory()->create();

    $this->get(route('courses.show', $published))->assertOk()->assertSee($published->title);
    $this->get(route('courses.show', $draft))->assertNotFound();
});
