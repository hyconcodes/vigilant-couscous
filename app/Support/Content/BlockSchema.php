<?php

namespace App\Support\Content;

use App\Enums\BlockType;
use App\Enums\CalloutTone;
use App\Enums\CheckpointKind;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BlockSchema
{
    /**
     * @param  array<int, mixed>  $blocks
     * @return list<array{id: string, type: string, data: array<string, mixed>}>
     */
    public static function normalize(array $blocks): array
    {
        $normalized = [];
        $seen = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = is_string($block['type'] ?? null) ? $block['type'] : null;

            if (! in_array($type, BlockType::values(), true)) {
                continue;
            }

            $id = is_string($block['id'] ?? null) && $block['id'] !== '' ? $block['id'] : self::newId();

            if (isset($seen[$id])) {
                $id = self::newId();
            }

            $seen[$id] = true;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            $normalized[] = [
                'id' => $id,
                'type' => $type,
                'data' => self::normalizeData($type, $data),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, string>
     */
    public static function errors(array $blocks, bool $allowImagePlaceholders = false): array
    {
        $errors = [];

        if ($blocks === []) {
            return ['Add at least one block to this Step.'];
        }

        foreach ($blocks as $index => $block) {
            $position = $index + 1;

            if (! is_array($block)) {
                $errors[] = "Block {$position} is not valid.";

                continue;
            }

            $type = $block['type'] ?? null;
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if (! in_array($type, BlockType::values(), true)) {
                $errors[] = "Block {$position} has an unknown type.";

                continue;
            }

            $label = 'Block '.$position.' ('.BlockType::from($type)->label().')';

            match ($type) {
                BlockType::Text->value => trim((string) ($data['markdown'] ?? '')) === ''
                    ? $errors[] = $label.' needs some text.'
                    : null,
                BlockType::Image->value => self::imageErrors($label, $data, $errors, $allowImagePlaceholders),
                BlockType::Video->value => self::videoErrors($label, $data, $errors),
                BlockType::Code->value => self::codeErrors($label, $data, $errors),
                BlockType::Callout->value => self::calloutErrors($label, $data, $errors),
                BlockType::Checkpoint->value => self::checkpointErrors($label, $data, $errors),
                default => null,
            };
        }

        return $errors;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return list<array{id: string, type: string, data: array<string, mixed>}>
     */
    public static function validateOrFail(array $blocks, bool $allowImagePlaceholders = false): array
    {
        $errors = self::errors($blocks, $allowImagePlaceholders);

        if ($errors !== []) {
            throw ValidationException::withMessages(['blocks' => $errors]);
        }

        return self::normalize($blocks);
    }

    /**
     * AI may suggest images, but it may never supply a path, URL or binary data.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, mixed>
     */
    public static function sanitizeAiImageBlocks(array $blocks): array
    {
        return array_map(function (mixed $block): mixed {
            if (! is_array($block) || ($block['type'] ?? null) !== BlockType::Image->value) {
                return $block;
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $data['path'] = '';
            $data['width'] = null;
            $data['height'] = null;

            return ['type' => BlockType::Image->value, 'data' => $data];
        }, $blocks);
    }

    /**
     * @return array{id: string, type: string, data: array<string, mixed>}
     */
    public static function blank(BlockType|string $type): array
    {
        $type = $type instanceof BlockType ? $type : BlockType::from($type);

        $data = match ($type) {
            BlockType::Text => ['markdown' => ''],
            BlockType::Image => ['path' => '', 'alt' => '', 'caption' => null, 'suggestion' => '', 'width' => null, 'height' => null],
            BlockType::Video => ['url' => '', 'title' => null],
            BlockType::Code => ['language' => 'text', 'filename' => null, 'code' => ''],
            BlockType::Callout => ['tone' => CalloutTone::Note->value, 'markdown' => ''],
            BlockType::Checkpoint => [
                'kind' => CheckpointKind::Reflect->value,
                'prompt' => 'What did you do?',
                'required' => true,
            ],
        };

        return ['id' => self::newId(), 'type' => $type->value, 'data' => $data];
    }

    public static function newId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeData(string $type, array $data): array
    {
        $string = static fn (string $key, string $default = ''): string => is_string($data[$key] ?? null)
            ? trim($data[$key])
            : $default;

        return match ($type) {
            BlockType::Text->value => ['markdown' => $string('markdown')],
            BlockType::Image->value => [
                'path' => $string('path'),
                'alt' => $string('alt'),
                'caption' => $string('caption') !== '' ? $string('caption') : null,
                'suggestion' => $string('suggestion') !== '' ? $string('suggestion') : null,
                'width' => is_numeric($data['width'] ?? null) ? (int) $data['width'] : null,
                'height' => is_numeric($data['height'] ?? null) ? (int) $data['height'] : null,
            ],
            BlockType::Video->value => [
                'url' => $string('url'),
                'title' => $string('title') !== '' ? $string('title') : null,
            ],
            BlockType::Code->value => [
                'language' => $string('language', 'text') !== '' ? $string('language', 'text') : 'text',
                'filename' => $string('filename') !== '' ? $string('filename') : null,
                'code' => is_string($data['code'] ?? null) ? $data['code'] : '',
            ],
            BlockType::Callout->value => [
                'tone' => in_array($data['tone'] ?? null, CalloutTone::values(), true)
                    ? $data['tone']
                    : CalloutTone::Note->value,
                'markdown' => $string('markdown'),
            ],
            BlockType::Checkpoint->value => [
                'kind' => in_array($data['kind'] ?? null, CheckpointKind::values(), true)
                    ? $data['kind']
                    : CheckpointKind::Reflect->value,
                'prompt' => $string('prompt'),
                'required' => (bool) ($data['required'] ?? true),
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function imageErrors(string $label, array $data, array &$errors, bool $allowPlaceholder = false): void
    {
        $path = trim((string) ($data['path'] ?? ''));
        $alt = trim((string) ($data['alt'] ?? ''));
        $suggestion = trim((string) ($data['suggestion'] ?? ''));

        if ($path === '') {
            if (! $allowPlaceholder) {
                $errors[] = $label.' needs an uploaded image.';
                $errors[] = $label.' needs alt text.';
            } elseif ($suggestion === '') {
                $errors[] = $label.' needs an image suggestion or an upload.';
            }

            return;
        }

        if ($alt === '') {
            $errors[] = $label.' needs alt text.';
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function videoErrors(string $label, array $data, array &$errors): void
    {
        $url = trim((string) ($data['url'] ?? ''));

        if ($url === '') {
            $errors[] = $label.' needs a video URL.';

            return;
        }

        if (VideoEmbed::embedUrl($url) === null) {
            $errors[] = $label.' must be a YouTube or Vimeo link.';
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function codeErrors(string $label, array $data, array &$errors): void
    {
        if (trim((string) ($data['language'] ?? '')) === '') {
            $errors[] = $label.' needs a language.';
        }

        if (trim((string) ($data['code'] ?? '')) === '') {
            $errors[] = $label.' needs code.';
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function calloutErrors(string $label, array $data, array &$errors): void
    {
        if (trim((string) ($data['markdown'] ?? '')) === '') {
            $errors[] = $label.' needs some text.';
        }

        if (! in_array($data['tone'] ?? null, CalloutTone::values(), true)) {
            $errors[] = $label.' has an invalid tone.';
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $errors
     */
    private static function checkpointErrors(string $label, array $data, array &$errors): void
    {
        if (trim((string) ($data['prompt'] ?? '')) === '') {
            $errors[] = $label.' needs a prompt.';
        }

        if (! in_array($data['kind'] ?? null, CheckpointKind::values(), true)) {
            $errors[] = $label.' has an invalid checkpoint type.';
        }
    }
}
