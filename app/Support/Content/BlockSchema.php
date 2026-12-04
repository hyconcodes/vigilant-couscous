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
    public static function errors(array $blocks): array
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
                BlockType::Image->value => self::imageErrors($label, $data, $errors),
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
    public static function validateOrFail(array $blocks): array
    {
        $errors = self::errors($blocks);

        if ($errors !== []) {
            throw ValidationException::withMessages(['blocks' => $errors]);
        }

        return self::normalize($blocks);
    }

    /**
     * @return array{id: string, type: string, data: array<string, mixed>}
     */
    public static function blank(BlockType|string $type): array
    {
        $type = $type instanceof BlockType ? $type : BlockType::from($type);

        $data = match ($type) {
            BlockType::Text => ['markdown' => ''],
            BlockType::Image => ['path' => '', 'alt' => '', 'caption' => null],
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
    private static function imageErrors(string $label, array $data, array &$errors): void
    {
        if (trim((string) ($data['path'] ?? '')) === '') {
            $errors[] = $label.' needs an uploaded image.';
        }

        if (trim((string) ($data['alt'] ?? '')) === '') {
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
