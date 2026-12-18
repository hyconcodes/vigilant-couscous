<?php

use App\Ai\Agents\BethAgent;
use App\Models\BethConversation;
use App\Models\BethMessage;
use App\Models\Build;
use App\Models\Step;
use App\Models\User;

beforeEach(function () {
    config(['ai.model' => 'test-model']);
});

/**
 * @return array{0: Build, 1: Step}
 */
function bethBuildWithStep(): array
{
    $build = Build::factory()->published()->create([
        'title' => 'Build a Button',
    ]);

    $step = Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'Wire the click handler',
    ]);

    return [$build->refresh(), $step];
}

it('saves a titled Beth conversation and both messages', function () {
    BethAgent::fake(['Start by checking the console for the real error.']);

    $user = User::factory()->create();
    [$build, $step] = bethBuildWithStep();

    $this->actingAs($user);

    $response = $this->post(route('beth.stream'), [
        'action' => 'custom',
        'question' => 'Why does my button do nothing?',
        'build_id' => $build->id,
        'step_id' => $step->id,
    ]);

    $response->assertOk();
    $content = $response->streamedContent();

    $conversation = BethConversation::query()->firstOrFail();

    expect($content)->toContain('"type":"conversation"')
        ->and($conversation->user_id)->toBe($user->id)
        ->and($conversation->title)->toBe('Why does my button do nothing?')
        ->and($conversation->build_id)->toBe($build->id)
        ->and($conversation->step_id)->toBe($step->id)
        ->and($conversation->build_title)->toBe('Build a Button')
        ->and($conversation->step_title)->toBe('Wire the click handler')
        ->and($conversation->messages)->toHaveCount(2)
        ->and($conversation->messages[0]->role)->toBe(BethMessage::RoleUser)
        ->and($conversation->messages[0]->content)->toBe('Why does my button do nothing?')
        ->and($conversation->messages[0]->prompt)->toContain('Why does my button do nothing?')
        ->and($conversation->messages[1]->role)->toBe(BethMessage::RoleAssistant)
        ->and($conversation->messages[1]->content)->toContain('Start by checking the console');
});

it('titles a conversation from the highlighted action', function () {
    BethAgent::fake(['That selector runs before the button exists.']);

    $user = User::factory()->create();
    [$build, $step] = bethBuildWithStep();

    $this->actingAs($user);

    $response = $this->post(route('beth.stream'), [
        'action' => 'explain',
        'selection' => 'const button = document.querySelector("#save");',
        'build_id' => $build->id,
        'step_id' => $step->id,
    ]);

    $response->assertOk();
    $response->streamedContent();

    expect(BethConversation::query()->firstOrFail()->title)
        ->toBe('Explain: const button = document.querySelector("#save");');
});

it('continues a saved conversation with its earlier messages as memory', function () {
    $user = User::factory()->create();
    [$build, $step] = bethBuildWithStep();

    $conversation = BethConversation::factory()->for($user)->create([
        'build_id' => $build->id,
        'step_id' => $step->id,
        'build_title' => $build->title,
        'step_title' => $step->title,
        'title' => 'Why does my button do nothing?',
        'last_message_at' => now()->subMinute(),
    ]);

    BethMessage::factory()->for($conversation, 'conversation')->create([
        'role' => BethMessage::RoleUser,
        'content' => 'Why does my button do nothing?',
        'prompt' => 'Answer the learner question about the current Step. Why does my button do nothing?',
        'action' => 'custom',
    ]);

    BethMessage::factory()->for($conversation, 'conversation')->assistant()->create([
        'content' => 'Check the console for the real error.',
    ]);

    BethAgent::fake(['Now check the Network tab for a failed request.']);

    $this->actingAs($user);

    $response = $this->post(route('beth.stream'), [
        'action' => 'custom',
        'question' => 'What should I check next?',
        'build_id' => $build->id,
        'step_id' => $step->id,
        'conversation_id' => $conversation->id,
    ]);

    $response->assertOk();
    $content = $response->streamedContent();

    BethAgent::assertPrompted(function ($prompt): bool {
        $messages = collect($prompt->messages ?? []);

        return $messages->contains(fn ($message): bool => $message->content === 'Check the console for the real error.')
            && $messages->contains(fn ($message): bool => str_contains((string) $message->content, 'Why does my button do nothing?'));
    });

    $conversation->refresh()->load('messages');

    expect($content)->toContain('"type":"conversation"')
        ->and($conversation->messages)->toHaveCount(4)
        ->and($conversation->messages->last()->role)->toBe(BethMessage::RoleAssistant)
        ->and($conversation->messages->last()->content)->toBe('Now check the Network tab for a failed request.');
});

it('lists and shows only the learner own saved conversations', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    [$build, $step] = bethBuildWithStep();

    $conversation = BethConversation::factory()->for($owner)->create([
        'build_id' => $build->id,
        'step_id' => $step->id,
        'build_title' => $build->title,
        'step_title' => $step->title,
        'title' => 'Button debugging',
        'last_message_at' => now(),
    ]);

    BethMessage::factory()->for($conversation, 'conversation')->create([
        'role' => BethMessage::RoleAssistant,
        'content' => 'Check the console.',
    ]);

    $this->actingAs($owner)
        ->getJson(route('beth.conversations.index'))
        ->assertOk()
        ->assertJsonPath('conversations.0.id', $conversation->id)
        ->assertJsonPath('conversations.0.title', 'Button debugging')
        ->assertJsonPath('conversations.0.step_title', $step->title);

    $this->actingAs($owner)
        ->getJson(route('beth.conversations.show', $conversation))
        ->assertOk()
        ->assertJsonPath('conversation.id', $conversation->id)
        ->assertJsonPath('messages.0.content', 'Check the console.');

    $this->actingAs($other)
        ->getJson(route('beth.conversations.index'))
        ->assertOk()
        ->assertJsonCount(0, 'conversations');

    $this->actingAs($other)
        ->getJson(route('beth.conversations.show', $conversation))
        ->assertForbidden();
});
