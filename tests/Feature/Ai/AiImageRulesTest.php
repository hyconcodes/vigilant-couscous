<?php

use App\Actions\Ai\QueueAiGeneration;
use App\Ai\Agents\BuildDraftAgent;
use App\Ai\Agents\StepBlocksAgent;
use App\Enums\AiGenerationKind;
use App\Models\Build;
use App\Models\Topic;
use App\Models\User;

beforeEach(function () {
    config(['ai.model' => 'test-model']);
});

/**
 * @return array<string, mixed>
 */
function aiImageDraft(string $checkpointKind = 'reflect'): array
{
    return [
        'title' => 'Build a Signup Form',
        'summary' => 'Create a small signup form and verify it in the browser.',
        'level' => 'beginner',
        'est_minutes' => 45,
        'steps' => [
            [
                'title' => 'Create the form',
                'est_minutes' => 10,
                'blocks' => [
                    ['type' => 'text', 'data' => ['markdown' => 'Create the form fields.']],
                    [
                        'type' => 'image',
                        'data' => [
                            'path' => 'https://example.com/generated.png',
                            'suggestion' => 'A screenshot of the finished form',
                            'alt' => 'A signup form with email and password fields',
                            'caption' => 'Your form should look like this.',
                            'width' => 1200,
                            'height' => 800,
                        ],
                    ],
                    ['type' => 'checkpoint', 'data' => ['kind' => $checkpointKind, 'prompt' => 'What did you build?', 'required' => true]],
                ],
            ],
        ],
    ];
}

it('keeps AI image suggestions but strips every path for publisher content', function () {
    BuildDraftAgent::fake([aiImageDraft()]);

    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherDraft, [
        'goal' => 'Build a signup form',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'access' => 'free',
        'suggest_images' => true,
    ]);

    $build = Build::query()->firstOrFail();
    $image = collect($build->steps[0]->blocks)->firstWhere('type', 'image');

    expect($image)->not->toBeNull()
        ->and($image['data']['path'])->toBe('')
        ->and($image['data']['suggestion'])->toBe('A screenshot of the finished form')
        ->and($image['data']['width'])->toBeNull()
        ->and($image['data']['height'])->toBeNull();
});

it('drops AI images when the publisher turns suggestions off', function () {
    BuildDraftAgent::fake([aiImageDraft()]);

    $mentor = User::factory()->mentor()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherDraft, [
        'goal' => 'Build a signup form',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'access' => 'free',
        'suggest_images' => false,
    ]);

    $build = Build::query()->firstOrFail();

    expect(collect($build->steps[0]->blocks)->firstWhere('type', 'image'))->toBeNull();
});

it('drops AI images from learner Builds', function () {
    BuildDraftAgent::fake([aiImageDraft()]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a signup form',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    $build = Build::query()->firstOrFail();

    expect(collect($build->steps[0]->blocks)->firstWhere('type', 'image'))->toBeNull();
});

it('converts screenshot checkpoints to reflections in learner Builds', function () {
    BuildDraftAgent::fake([aiImageDraft('screenshot')]);

    $user = User::factory()->create();
    $topic = Topic::factory()->create();

    app(QueueAiGeneration::class)->handle($user, AiGenerationKind::LearnerBuild, [
        'goal' => 'Build a signup form',
        'topic_id' => $topic->id,
        'topic' => $topic->name,
        'level' => 'beginner',
        'time_available' => '3 to 5 hours per week',
    ]);

    $checkpoint = collect(Build::query()->firstOrFail()->steps[0]->blocks)->firstWhere('type', 'checkpoint');

    expect($checkpoint['data']['kind'])->toBe('reflect');
});

it('lets a publisher AI rewrite leave image placeholders and screenshot checkpoints', function () {
    StepBlocksAgent::fake([[
        'blocks' => [
            ['type' => 'text', 'data' => ['markdown' => 'Create the form fields.']],
            [
                'type' => 'image',
                'data' => [
                    'path' => 'https://example.com/generated.png',
                    'suggestion' => 'A screenshot of the finished form',
                    'alt' => 'A signup form with email and password fields',
                ],
            ],
            ['type' => 'checkpoint', 'data' => ['kind' => 'screenshot', 'prompt' => 'Upload your form', 'required' => true]],
        ],
    ]]);

    $mentor = User::factory()->mentor()->create();
    $build = Build::factory()->for($mentor, 'owner')->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    app(QueueAiGeneration::class)->handle($mentor, AiGenerationKind::PublisherRewrite, [
        'build_title' => $build->title,
        'step_title' => $step->title,
        'instruction' => 'Add a picture and ask for a screenshot',
        'blocks' => $step->blocks,
        'step_id' => $step->id,
        'suggest_images' => true,
    ], $step);

    $blocks = $step->fresh()->blocks;
    $image = collect($blocks)->firstWhere('type', 'image');
    $checkpoint = collect($blocks)->firstWhere('type', 'checkpoint');

    expect($image['data']['path'])->toBe('')
        ->and($image['data']['suggestion'])->toBe('A screenshot of the finished form')
        ->and($checkpoint['data']['kind'])->toBe('screenshot');
});
