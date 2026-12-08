<?php

use App\Actions\Ai\QueueAiGeneration;
use App\Ai\Agents\BuildDraftAgent;
use App\Ai\Agents\JobPlanAgent;
use App\Ai\Agents\ShowcaseWriteupAgent;
use App\Ai\Agents\StepBlocksAgent;
use App\Ai\AiQuota;
use App\Ai\ShowcaseWriteupContext;
use App\Enums\AccessType;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\BuildOrigin;
use App\Enums\StepProgressStatus;
use App\Enums\Visibility;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Showcase;
use App\Models\StepProgress;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\AiFixtures;

beforeEach(function () {
    config(['ai.model' => 'test-model']);
});

function aiCompletedBuild(User $user): Build
{
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();
    $checkpoint = collect($step->blocks)->firstWhere('type', 'checkpoint');

    StepProgress::factory()->create([
        'user_id' => $user->id,
        'step_id' => $step->id,
        'status' => StepProgressStatus::Completed,
        'responses' => [$checkpoint['id'] => 'I built the form and the list.'],
        'completed_at' => now(),
    ]);

    return $build;
}

it('generates a private learner Build and logs the generation', function () {
    BuildDraftAgent::fake([AiFixtures::buildDraft()]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create(['name' => 'Web development']);

    $generation = app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a small todo app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    $build = Build::query()->firstOrFail();

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Succeeded)
        ->and($build->origin)->toBe(BuildOrigin::AiLearner)
        ->and($build->visibility)->toBe(Visibility::Private)
        ->and($build->ai_assisted)->toBeTrue()
        ->and($build->status->value)->toBe('draft')
        ->and($build->steps)->toHaveCount(2)
        ->and($build->steps[0]->blocks[1]['type'])->toBe('checkpoint');

    BuildDraftAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'todo app'));
});

it('refuses unsafe AI requests', function () {
    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    expect(fn () => app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Teach me how to build ransomware that steals passwords',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]))->toThrow(ValidationException::class);

    expect(AiGeneration::query()->count())->toBe(0);
});

it('enforces the daily learner Build quota and ignores failed generations', function () {
    BuildDraftAgent::fake([AiFixtures::buildDraft()]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    AiGeneration::factory()->count(2)->succeeded()->create([
        'user_id' => $user->id,
        'kind' => AiGenerationKind::LearnerBuild,
    ]);

    AiGeneration::factory()->failed()->create([
        'user_id' => $user->id,
        'kind' => AiGenerationKind::LearnerBuild,
    ]);

    expect(app(AiQuota::class)->remaining($user, AiGenerationKind::LearnerBuild))->toBe(1);

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a small todo app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    expect(AiGeneration::query()->where('user_id', $user->id)->count())->toBe(4);

    expect(fn () => app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build another app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]))->toThrow(ValidationException::class);
});

it('retries once when the model returns invalid structured output', function () {
    BuildDraftAgent::fake([
        ['title' => 'Missing the rest'],
        AiFixtures::buildDraft(),
    ]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    $generation = app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a small todo app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Succeeded)
        ->and(Build::query()->count())->toBe(1);

    BuildDraftAgent::assertPromptedTimes(2);
});

it('normalizes invalid AI block values before saving', function () {
    $draft = AiFixtures::buildDraft();
    $draft['steps'][1]['blocks'][1]['data']['tone'] = 'info';

    BuildDraftAgent::fake([$draft]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a small todo app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    $build = Build::query()->firstOrFail();
    $callout = collect($build->steps[1]->blocks)->firstWhere('type', 'callout');

    expect($callout['data']['tone'])->toBe('note');
});

it('creates an editable publisher draft', function () {
    BuildDraftAgent::fake([AiFixtures::buildDraft()]);

    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherDraft, [
        'goal' => 'Build a small todo app',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'intermediate',
        'access' => AccessType::Free->value,
    ]);

    $build = Build::query()->firstOrFail();

    expect($build->origin)->toBe(BuildOrigin::Mentor)
        ->and($build->visibility)->toBe(Visibility::Public)
        ->and($build->ai_assisted)->toBeTrue()
        ->and($build->status->value)->toBe('draft')
        ->and($build->owner_id)->toBe($mentor->id);
});

it('generates and rewrites Step blocks for a publisher', function () {
    StepBlocksAgent::fake([
        ['blocks' => AiFixtures::blocks()],
        ['blocks' => AiFixtures::blocks()],
    ]);

    $mentor = User::factory()->mentor()->create();
    $build = Build::factory()->for($mentor, 'owner')->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherStepBlocks, [
        'build_title' => $build->title,
        'step_title' => $step->title,
        'blocks' => [],
        'step_id' => $step->id,
    ], $step);

    expect($step->fresh()->blocks)->toHaveCount(2);

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherRewrite, [
        'build_title' => $build->title,
        'step_title' => $step->title,
        'instruction' => 'Simplify it',
        'blocks' => $step->fresh()->blocks,
        'step_id' => $step->id,
    ], $step);

    expect($step->fresh()->blocks[0]['type'])->toBe('text');
});

it('writes a grounded Showcase draft from the learner responses', function () {
    ShowcaseWriteupAgent::fake([AiFixtures::writeup()]);

    $user = User::factory()->create();
    $build = aiCompletedBuild($user);

    $showcase = Showcase::factory()->for($user)->create([
        'build_id' => $build->id,
        'summary_final' => '',
        'summary_ai' => null,
        'skills' => [],
        'challenges' => '',
    ]);

    $context = app(ShowcaseWriteupContext::class)->for($showcase);

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::ShowcaseWriteup, [
        ...$context,
        'showcase_id' => $showcase->id,
    ], $showcase);

    $showcase->refresh();

    expect($showcase->summary_ai)->toBe(AiFixtures::writeup()['summary'])
        ->and($showcase->summary_final)->toBe(AiFixtures::writeup()['summary'])
        ->and($showcase->skills)->toBe(AiFixtures::writeup()['skills'])
        ->and($showcase->challenges)->toBe(AiFixtures::writeup()['challenges']);

    ShowcaseWriteupAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'I built the form and the list.'));
});

it('drives learner generation from the generate page', function () {
    BuildDraftAgent::fake([AiFixtures::buildDraft()]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::generate.show')
        ->set('goal', 'Build a small todo app')
        ->set('topicId', $topic->id)
        ->set('level', 'beginner')
        ->set('timeAvailable', '3_5')
        ->call('generate')
        ->assertHasNoErrors()
        ->call('checkGeneration')
        ->assertRedirect(route('builds.show', Build::query()->firstOrFail()));

    expect(Build::query()->firstOrFail()->origin)->toBe(BuildOrigin::AiLearner);
});

it('drives publisher draft generation from the Studio create page', function () {
    BuildDraftAgent::fake([AiFixtures::buildDraft()]);

    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($mentor);

    Livewire::test('pages::studio.builds.create')
        ->set('aiGoal', 'Build a small todo app')
        ->set('topicId', $topic->id)
        ->set('level', 'beginner')
        ->set('access', 'free')
        ->call('generateWithAi')
        ->assertHasNoErrors()
        ->call('checkAiGeneration')
        ->assertRedirect(route('studio.builds.edit', Build::query()->firstOrFail()));
});

it('applies an AI write-up from the Showcase editor', function () {
    ShowcaseWriteupAgent::fake([AiFixtures::writeup()]);

    $user = User::factory()->create();
    $build = aiCompletedBuild($user);

    $this->actingAs($user);

    Livewire::test('pages::showcases.edit', ['build' => $build])
        ->set('title', 'My Todo App')
        ->call('generateWriteup')
        ->assertHasNoErrors()
        ->call('checkWriteup')
        ->assertHasNoErrors();

    $showcase = Showcase::query()->where('user_id', $user->id)->firstOrFail();

    expect($showcase->summary_ai)->toBe(AiFixtures::writeup()['summary'])
        ->and($showcase->summary_final)->toBe(AiFixtures::writeup()['summary']);
});

it('creates a phased private Path from a job description', function () {
    JobPlanAgent::fake([AiFixtures::jobPlan('path')]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    $generation = app(QueueAiGeneration::class)->handle($user, AiGenerationKind::JobPlan, [
        'job_description' => 'Frontend developer: HTML, CSS, JavaScript and accessibility.',
        'output_type' => 'path',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
    ]);

    $path = Path::query()->firstOrFail();

    expect($generation->fresh()->status)->toBe(AiGenerationStatus::Succeeded)
        ->and($path->owner_id)->toBe($user->id)
        ->and($path->status->value)->toBe('draft')
        ->and($path->phases)->toHaveCount(2)
        ->and($path->phases->flatMap->items)->toHaveCount(2)
        ->and(Build::query()->where('origin', BuildOrigin::AiLearner->value)->count())->toBe(2)
        ->and($generation->fresh()->output['path_id'])->toBe($path->id);
});

it('creates a Playlist from a job description', function () {
    JobPlanAgent::fake([AiFixtures::jobPlan('playlist')]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::JobPlan, [
        'job_description' => 'Junior developer with JavaScript and HTML.',
        'output_type' => 'playlist',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
    ]);

    $playlist = Playlist::query()->firstOrFail();

    expect($playlist->owner_id)->toBe($user->id)
        ->and($playlist->items)->toHaveCount(2)
        ->and($playlist->status->value)->toBe('draft');
});

it('creates one Build from a job description', function () {
    JobPlanAgent::fake([AiFixtures::jobPlan('build')]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::JobPlan, [
        'job_description' => 'Frontend role needing a portfolio project.',
        'output_type' => 'build',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
    ]);

    expect(Build::query()->count())->toBe(1)
        ->and(Path::query()->count())->toBe(0)
        ->and(Playlist::query()->count())->toBe(0);
});

it('drives a job-description Path from the generate page', function () {
    JobPlanAgent::fake([AiFixtures::jobPlan('path')]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::generate.show')
        ->set('mode', 'job')
        ->set('jobDescription', 'Frontend developer: HTML, CSS, JavaScript.')
        ->set('planOutput', 'path')
        ->set('topicId', $topic->id)
        ->set('level', 'beginner')
        ->call('generate')
        ->assertHasNoErrors()
        ->call('checkGeneration')
        ->assertRedirect(route('paths.show', Path::query()->firstOrFail()));
});

it('shows the active AI provider to admins without exposing the key', function () {
    config([
        'ai.default' => 'openai-compatible',
        'ai.model' => 'test-model',
        'ai.providers.openai-compatible.key' => 'super-secret-key',
        'ai.providers.openai-compatible.url' => 'https://ai.example.test/v1',
    ]);

    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.ai-usage.index'))
        ->assertOk()
        ->assertSee('openai-compatible')
        ->assertSee('test-model')
        ->assertSee('https://ai.example.test/v1')
        ->assertSee('Configured')
        ->assertDontSee('super-secret-key');
});
