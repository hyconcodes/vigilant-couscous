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
