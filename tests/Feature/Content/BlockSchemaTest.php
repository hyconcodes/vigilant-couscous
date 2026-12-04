<?php

use App\Enums\BlockType;
use App\Support\Content\BlockSchema;
use App\Support\Content\MarkdownRenderer;
use App\Support\Content\VideoEmbed;

it('normalizes a valid block list', function () {
    $text = BlockSchema::blank(BlockType::Text);
    $text['data']['markdown'] = 'Hello **world**';

    $blocks = BlockSchema::normalize([$text, BlockSchema::blank(BlockType::Checkpoint)]);

    expect($blocks)->toHaveCount(2)
        ->and($blocks[0]['type'])->toBe('text')
        ->and($blocks[0]['id'])->not->toBe('')
        ->and($blocks[1]['data']['required'])->toBeTrue();
});

it('reports missing required block data', function () {
    $errors = BlockSchema::errors([
        ['id' => '1', 'type' => 'text', 'data' => ['markdown' => '']],
        ['id' => '2', 'type' => 'image', 'data' => ['path' => '', 'alt' => '']],
        ['id' => '3', 'type' => 'video', 'data' => ['url' => 'https://example.com/video']],
        ['id' => '4', 'type' => 'checkpoint', 'data' => ['kind' => 'nope', 'prompt' => '']],
    ]);

    expect($errors)->not->toBeEmpty();
});

it('allows only youtube and vimeo videos', function () {
    expect(VideoEmbed::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'))
        ->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(VideoEmbed::embedUrl('https://vimeo.com/123456789'))
        ->toBe('https://player.vimeo.com/video/123456789')
        ->and(VideoEmbed::embedUrl('https://example.com/video'))
        ->toBeNull();
});

it('strips raw html from markdown', function () {
    $html = MarkdownRenderer::toHtml('Hello <script>alert(1)</script> **world**');

    expect($html)->not->toContain('<script>')
        ->toContain('<strong>world</strong>');
});
