<?php

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Step;
use App\Models\User;
use App\Support\Content\BlockSchema;
use Database\Seeders\DemoContentSeeder;
use Database\Seeders\TopicSeeder;

beforeEach(function () {
    $this->seed(TopicSeeder::class);
    $this->admin = User::factory()->superadmin()->create();
});

it('seeds two complete published Courses with three Builds each', function () {
    $this->seed(DemoContentSeeder::class);

    $courses = Course::query()->whereIn('slug', ['git-and-github-basics', 'prompt-engineering-basics'])->get();

    expect($courses)->toHaveCount(2)
        ->and($courses->every(fn (Course $course): bool => $course->status === BuildStatus::Published))->toBeTrue()
        ->and($courses->every(fn (Course $course): bool => $course->access === AccessType::Pass))->toBeTrue()
        ->and($courses->every(fn (Course $course): bool => $course->owner_id === $this->admin->id))->toBeTrue();

    expect(Build::query()->whereIn('slug', [
        'your-first-git-project',
        'put-your-work-on-github',
        'work-with-others-in-git',
        'your-first-great-prompt',
        'turn-prompts-into-a-workflow',
        'build-a-small-ai-helper',
    ])->count())->toBe(6);

    expect(Step::query()->count())->toBe(24);

    Course::query()->each(function (Course $course): void {
        expect($course->items()->count())->toBe(3);
    });
});

it('gives every Step a teaching block and a required final Checkpoint', function () {
    $this->seed(DemoContentSeeder::class);

    Step::query()->each(function (Step $step): void {
        $blocks = $step->blocks ?? [];
        $last = collect($blocks)->last();

        expect(BlockSchema::errors($blocks))->toBe([])
            ->and($type = $last['type'] ?? null)->toBe('checkpoint')
            ->and($last['data']['required'] ?? false)->toBeTrue()
            ->and(trim((string) ($last['data']['prompt'] ?? '')))->not->toBe('');
    });
});

it('is safe to run more than once without duplicating content or changing block ids', function () {
    $this->seed(DemoContentSeeder::class);

    $firstStep = Step::query()->where('position', 1)->orderBy('id')->firstOrFail();
    $firstIds = collect($firstStep->blocks)->pluck('id')->all();

    $this->seed(DemoContentSeeder::class);

    $firstStep->refresh();

    expect(Course::query()->count())->toBe(2)
        ->and(Build::query()->count())->toBe(6)
        ->and(Step::query()->count())->toBe(24)
        ->and(collect($firstStep->blocks)->pluck('id')->all())->toBe($firstIds);
});

it('shows both seeded Courses in Explore', function () {
    $this->seed(DemoContentSeeder::class);

    $this->get(route('explore'))
        ->assertOk()
        ->assertSee('Git &amp; GitHub', false)
        ->assertSee('Prompt Engineering');
});

it('exposes the seeded Course pages and their Build outlines', function () {
    $this->seed(DemoContentSeeder::class);

    $course = Course::query()->where('slug', 'git-and-github-basics')->firstOrFail();

    $this->get(route('courses.show', $course))
        ->assertOk()
        ->assertSee('Git &amp; GitHub', false)
        ->assertSee('Your First Git Project')
        ->assertSee('Put Your Work on GitHub')
        ->assertSee('Work With Others Without Fear');
});
