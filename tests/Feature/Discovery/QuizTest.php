<?php

use App\Actions\Discovery\RecommendPaths;
use App\Enums\Level;
use App\Models\Path;
use App\Models\QuizAttempt;
use App\Models\Topic;
use App\Models\User;
use Livewire\Livewire;

it('requires authentication to take the onboarding quiz', function () {
    $this->get(route('quiz.show'))->assertRedirect(route('login'));
});

it('ranks published paths by topic, level and goal', function () {
    $frontend = Topic::factory()->create(['name' => 'Frontend']);
    $backend = Topic::factory()->create(['name' => 'Backend']);

    $matched = Path::factory()->published()->create([
        'topic_id' => $frontend->id,
        'level' => Level::Beginner,
        'title' => 'Build a portfolio project',
        'summary' => 'Ship work you can show.',
        'goal' => 'Build and ship a portfolio project.',
    ]);

    $other = Path::factory()->published()->create([
        'topic_id' => $backend->id,
        'level' => Level::Advanced,
        'title' => 'Advanced systems',
        'summary' => 'Deep backend work.',
        'goal' => 'Go deep on backend systems.',
    ]);

    Path::factory()->create(['topic_id' => $frontend->id]);

    $recommendations = app(RecommendPaths::class)->handle([
        'goal' => 'build_project',
        'level' => Level::Beginner->value,
        'topics' => [$frontend->id],
    ]);

    expect($recommendations->pluck('id')->all())->toBe([$matched->id, $other->id]);
});

it('puts the published Zero Path first for never-coded learners', function () {
    $frontend = Topic::factory()->create(['name' => 'Frontend']);
    $backend = Topic::factory()->create(['name' => 'Backend']);

    $matched = Path::factory()->published()->create([
        'topic_id' => $frontend->id,
        'level' => Level::Beginner,
        'title' => 'Build a portfolio project',
        'summary' => 'Ship work you can show.',
        'goal' => 'Build and ship a portfolio project.',
    ]);

    $zero = Path::factory()->published()->create([
        'slug' => Path::ZERO_SLUG,
        'topic_id' => $backend->id,
        'level' => Level::Beginner,
        'title' => 'Zero Path',
        'summary' => 'Start from the very beginning.',
        'goal' => 'Learn the basics.',
    ]);

    $recommendations = app(RecommendPaths::class)->handle([
        'goal' => 'build_project',
        'level' => Level::Beginner->value,
        'topics' => [$frontend->id],
    ]);

    expect($recommendations->first()->is($zero))->toBeTrue()
        ->and($recommendations->pluck('id')->all())->toContain($matched->id);
});

it('does not force the Zero Path for experienced learners', function () {
    $topic = Topic::factory()->create(['name' => 'Frontend']);

    $advanced = Path::factory()->published()->create([
        'topic_id' => $topic->id,
        'level' => Level::Advanced,
        'title' => 'Advanced frontend systems',
        'summary' => 'Build production frontend systems.',
        'goal' => 'Build and ship professional projects.',
    ]);

    Path::factory()->published()->create([
        'slug' => Path::ZERO_SLUG,
        'topic_id' => $topic->id,
        'level' => Level::Beginner,
        'title' => 'Zero Path',
        'summary' => 'Start from the very beginning.',
        'goal' => 'Learn the basics.',
    ]);

    $recommendations = app(RecommendPaths::class)->handle([
        'goal' => 'build_project',
        'level' => Level::Advanced->value,
        'topics' => [$topic->id],
    ]);

    expect($recommendations->first()->is($advanced))->toBeTrue();
});

it('ignores an unpublished Zero Path', function () {
    $topic = Topic::factory()->create(['name' => 'Frontend']);

    $draft = Path::factory()->create([
        'slug' => Path::ZERO_SLUG,
        'topic_id' => $topic->id,
        'level' => Level::Beginner,
        'title' => 'Zero Path',
    ]);

    $published = Path::factory()->published()->create([
        'topic_id' => $topic->id,
        'level' => Level::Beginner,
        'title' => 'Published beginner Path',
    ]);

    $recommendations = app(RecommendPaths::class)->handle([
        'goal' => 'build_project',
        'level' => Level::Beginner->value,
        'topics' => [$topic->id],
    ]);

    expect($recommendations->pluck('id')->all())
        ->toContain($published->id)
        ->not->toContain($draft->id);
});

it('shows never-coded labels and the Zero Path badge', function () {
    $user = User::factory()->create();
    $topic = Topic::factory()->create();
    $zero = Path::factory()->published()->create([
        'slug' => Path::ZERO_SLUG,
        'topic_id' => $topic->id,
        'level' => Level::Beginner,
        'title' => 'Zero Path',
    ]);

    $this->actingAs($user);

    Livewire::test('pages::quiz.show')
        ->set('goal', 'build_project')
        ->call('next')
        ->assertSee('Never coded')
        ->assertSee('Dabbled a little')
        ->assertSee('Some experience')
        ->set('level', Level::Beginner->value)
        ->set('topics', [$topic->id])
        ->set('weeklyTime', '3_5')
        ->set('device', 'laptop')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('recommendationIds.0', $zero->id)
        ->assertSee('Start here');
});

it('saves a quiz attempt and shows the main recommendation', function () {
    $user = User::factory()->create();
    $topic = Topic::factory()->create();
    $path = Path::factory()->published()->create([
        'topic_id' => $topic->id,
        'level' => Level::Beginner,
    ]);

    $this->actingAs($user);

    Livewire::test('pages::quiz.show')
        ->assertSet('completed', false)
        ->set('goal', 'build_project')
        ->set('level', Level::Beginner->value)
        ->set('topics', [$topic->id])
        ->set('weeklyTime', '3_5')
        ->set('device', 'laptop')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('completed', true)
        ->assertSee($path->title);

    $attempt = QuizAttempt::query()->where('user_id', $user->id)->firstOrFail();

    expect($attempt->recommended_path_id)->toBe($path->id)
        ->and($attempt->answers['goal'])->toBe('build_project')
        ->and($attempt->answers['topics'])->toBe([$topic->id])
        ->and($attempt->completed_at)->not->toBeNull();
});

it('validates each quiz step before continuing', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::quiz.show')
        ->call('next')
        ->assertHasErrors('goal')
        ->assertSet('step', 0);
});

it('can retake the quiz', function () {
    $user = User::factory()->create();
    $topic = Topic::factory()->create();
    Path::factory()->published()->create(['topic_id' => $topic->id]);

    $this->actingAs($user);

    Livewire::test('pages::quiz.show')
        ->set('goal', 'build_project')
        ->set('level', Level::Beginner->value)
        ->set('topics', [$topic->id])
        ->set('weeklyTime', '3_5')
        ->set('device', 'laptop')
        ->call('submit')
        ->assertSet('completed', true)
        ->call('retake')
        ->assertSet('completed', false)
        ->assertSet('step', 0)
        ->assertSet('goal', '')
        ->assertSet('topics', []);
});

it('selects and clears topic chips when a learner clicks them', function () {
    $this->actingAs(User::factory()->create());
    $topic = Topic::factory()->create();

    Livewire::test('pages::quiz.show')
        ->set('step', 2)
        ->call('toggleTopic', $topic->id)
        ->assertSet('topics', [$topic->id])
        ->assertSee('aria-pressed="true"', false)
        ->call('toggleTopic', $topic->id)
        ->assertSet('topics', [])
        ->assertSee('aria-pressed="false"', false);
});

it('stops topic selection at three', function () {
    $this->actingAs(User::factory()->create());
    $topics = Topic::factory()->count(4)->create();

    $component = Livewire::test('pages::quiz.show')->set('step', 2);

    foreach ($topics->take(3) as $topic) {
        $component->call('toggleTopic', $topic->id);
    }

    $component
        ->assertSet('topics', $topics->take(3)->pluck('id')->all())
        ->call('toggleTopic', $topics[3]->id)
        ->assertHasErrors('topics')
        ->assertSet('topics', $topics->take(3)->pluck('id')->all());
});

it('prompts a learner who has not taken the quiz on the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('me'))
        ->assertOk()
        ->assertSee('Take your starting-point quiz');

    QuizAttempt::factory()->for($user)->create();

    $this->actingAs($user->fresh())
        ->get(route('me'))
        ->assertOk()
        ->assertDontSee('Take your starting-point quiz');
});
