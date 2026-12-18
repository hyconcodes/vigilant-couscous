<?php

use App\Actions\Content\PublishBuild;
use App\Models\Build;
use App\Support\Content\BlockSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

it('keeps an image suggestion as an author placeholder', function () {
    $blocks = BlockSchema::normalize([
        [
            'type' => 'image',
            'data' => [
                'suggestion' => 'A screenshot of the finished form',
                'alt' => 'The form with two fields',
                'caption' => 'Your form should look like this.',
            ],
        ],
        ['type' => 'text', 'data' => ['markdown' => 'Build the form.']],
        ['type' => 'checkpoint', 'data' => ['kind' => 'reflect', 'prompt' => 'What did you build?', 'required' => true]],
    ]);

    expect($blocks[0]['data']['path'])->toBe('')
        ->and($blocks[0]['data']['suggestion'])->toBe('A screenshot of the finished form')
        ->and($blocks[0]['data']['caption'])->toBe('Your form should look like this.')
        ->and(BlockSchema::errors($blocks, allowImagePlaceholders: true))->toBe([])
        ->and(BlockSchema::errors($blocks))->not->toBeEmpty();
});

it('requires an uploaded image and alt text before publishing', function () {
    $build = Build::factory()->withSteps(1)->create();
    $step = $build->steps()->firstOrFail();

    $step->forceFill([
        'blocks' => BlockSchema::normalize([
            ['type' => 'text', 'data' => ['markdown' => 'Build the form.']],
            ['type' => 'image', 'data' => ['suggestion' => 'A screenshot of the form', 'alt' => '']],
            ['type' => 'checkpoint', 'data' => ['kind' => 'reflect', 'prompt' => 'What did you build?', 'required' => true]],
        ]),
    ])->save();

    expect(fn () => app(PublishBuild::class)->handle($build->refresh(), $build->owner))
        ->toThrow(ValidationException::class);

    $blocks = $step->fresh()->blocks;
    $blocks[1]['data']['path'] = 'builds/'.$build->id.'/blocks/form.webp';
    $blocks[1]['data']['alt'] = 'The finished form with two fields';

    $step->forceFill(['blocks' => $blocks])->save();

    expect($build->refresh()->status->value)->toBe('draft')
        ->and(app(PublishBuild::class)->handle($build->refresh(), $build->owner)->status->value)->not->toBe('draft');
});

it('renders lesson images in an accessible enlarge dialog', function () {
    Storage::fake('r2');

    $this->blade('<x-block.image :data="$data" />', [
        'data' => [
            'path' => 'builds/1/blocks/form.webp',
            'alt' => 'The finished form with two fields',
            'caption' => 'Your form should look like this.',
        ],
    ])
        ->assertSee('Image preview')
        ->assertSee('Tap to enlarge')
        ->assertSee('alt="The finished form with two fields"', false)
        ->assertSee('Your form should look like this.');
});

it('shows an author placeholder instead of an image before upload', function () {
    $this->blade('<x-block.image :data="$data" />', [
        'data' => ['path' => '', 'alt' => 'Waiting for upload', 'suggestion' => 'A screenshot of the form'],
    ])
        ->assertSee('Waiting for upload')
        ->assertDontSee('Image preview');
});
