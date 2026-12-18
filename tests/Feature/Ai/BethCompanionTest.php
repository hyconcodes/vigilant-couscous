<?php

use App\Ai\Agents\BethAgent;
use App\Ai\BethContext;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\StepProgressStatus;
use App\Models\AiGeneration;
use App\Models\BethConversation;
use App\Models\Build;
use App\Models\Path;
use App\Models\PathItem;
use App\Models\PathPhase;
use App\Models\Showcase;
use App\Models\StepProgress;
use App\Models\User;

beforeEach(function () {
    config(['ai.model' => 'test-model']);
});

it('builds a rich learning context for Beth', function () {
    $user = User::factory()->create(['name' => 'Ada Okafor']);
    $build = Build::factory()->published()->withSteps(2)->create([
        'title' => 'Build a To-do App',
        'summary' => 'Practice forms and state.',
    ]);

    $first = $build->steps[0];
    $second = $build->steps[1];

    StepProgress::factory()->create([
        'user_id' => $user->id,
        'step_id' => $first->id,
        'status' => StepProgressStatus::Completed,
        'completed_at' => now(),
        'responses' => [],
    ]);

    $path = Path::factory()->published()->create(['title' => 'Frontend Path', 'goal' => 'Get a frontend role']);
    $phase = PathPhase::factory()->for($path)->create(['position' => 1]);
    PathItem::factory()->for($phase, 'phase')->create([
        'itemable_type' => Build::class,
        'itemable_id' => $build->id,
        'position' => 1,
    ]);

    Showcase::factory()->for($user)->create([
        'build_id' => $build->id,
        'title' => 'My To-do Showcase',
        'skills' => ['HTML', 'JavaScript'],
    ]);

    $context = app(BethContext::class)->for($user, $build->refresh(), $second);

    expect($context['learner']['name'])->toBe('Ada Okafor')
        ->and($context['current_build']['steps_done'])->toBe(1)
        ->and($context['current_build']['steps_left'])->toContain($second->title)
        ->and($context['current_step']['title'])->toBe($second->title)
        ->and($context['paths'][0]['title'])->toBe('Frontend Path')
        ->and($context['portfolio']['count'])->toBe(1);
});

it('streams Beth answers with the selection and learner context', function () {
    BethAgent::fake(['Start by checking the console for the real error.']);

    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps(1)->create(['title' => 'Build a Button']);
    $step = $build->steps()->firstOrFail();

    $this->actingAs($user);

    $response = $this->post(route('beth.stream'), [
        'action' => 'explain',
        'selection' => 'const button = document.querySelector("#save");',
        'build_id' => $build->id,
        'step_id' => $step->id,
    ]);

    $response->assertOk();
    $content = $response->streamedContent();

    $streamed = collect(explode("\n", (string) $content))
        ->filter(fn (string $line): bool => str_starts_with($line, 'data: '))
        ->map(fn (string $line): ?array => json_decode(substr($line, 6), true))
        ->filter(fn ($event): bool => is_array($event) && ($event['type'] ?? null) === 'text_delta')
        ->map(fn (array $event): string => (string) $event['delta'])
        ->implode('');

    expect($content)->toContain('text_delta')
        ->and($streamed)->toContain('Start by checking the console');

    BethAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'querySelector'));

    $generation = AiGeneration::query()
        ->where('kind', AiGenerationKind::BethCompanion->value)
        ->latest('id')
        ->firstOrFail();

    expect($generation->status)->toBe(AiGenerationStatus::Succeeded)
        ->and($generation->output['text'])->toContain('Start by checking the console');
});

it('requires authentication for Beth', function () {
    $build = Build::factory()->published()->withSteps(1)->create();

    $this->post(route('beth.stream'), [
        'action' => 'explain',
        'selection' => 'some text',
        'build_id' => $build->id,
    ])->assertRedirect(route('login'));
});

it('answers a general question without a Build or Step', function () {
    BethAgent::fake(['Start with the Zero Path, then open the first Build.']);

    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->post(route('beth.stream'), [
        'action' => 'custom',
        'question' => 'Where should I start?',
    ]);

    $response->assertOk();
    $content = $response->streamedContent();

    $conversation = BethConversation::query()->firstOrFail();

    expect($content)->toContain('"type":"conversation"')
        ->and($conversation->build_id)->toBeNull()
        ->and($conversation->step_id)->toBeNull()
        ->and($conversation->title)->toBe('Where should I start?');
});

it('shows the Beth bubble on authenticated pages', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps(1)->create();

    $this->actingAs($user)
        ->get(route('me'))
        ->assertOk()
        ->assertSee('Ask Beth')
        ->assertSee('data-highlight-open="0"', false);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Ask Beth')
        ->assertSee('data-highlight-open="0"', false);

    $this->get(route('learn.show', $build))
        ->assertOk()
        ->assertSee('Ask Beth')
        ->assertSee('data-highlight-open="1"', false);
});

it('blocks Beth on content the learner cannot access', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->passOnly()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    $this->actingAs($user)
        ->post(route('beth.stream'), [
            'action' => 'explain',
            'selection' => 'some text',
            'build_id' => $build->id,
            'step_id' => $step->id,
        ])
        ->assertForbidden();
});

it('returns a friendly error when Beth is out of scope', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    $this->actingAs($user)
        ->post(route('beth.stream'), [
            'action' => 'custom',
            'question' => 'Give me legal advice about this contract.',
            'build_id' => $build->id,
            'step_id' => $step->id,
        ])
        ->assertStatus(422);
});
