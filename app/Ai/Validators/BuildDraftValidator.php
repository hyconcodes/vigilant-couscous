<?php

namespace App\Ai\Validators;

use App\Ai\InvalidAiOutputException;
use App\Enums\BlockType;
use App\Enums\Level;
use App\Support\Content\BlockSchema;
use Illuminate\Validation\ValidationException;

final class BuildDraftValidator
{
    /**
     * @param  array<string, mixed>  $output
     * @return array{title: string, summary: string, level: string, est_minutes: int, steps: list<array{title: string, est_minutes: int, blocks: list<array<string, mixed>>}>}
     */
    public function validate(array $output, bool $allowImages = false, bool $allowScreenshots = false): array
    {
        $title = mb_substr(trim((string) ($output['title'] ?? '')), 0, 160);
        $summary = mb_substr(trim((string) ($output['summary'] ?? '')), 0, 2000);
        $level = (string) ($output['level'] ?? '');
        $steps = $output['steps'] ?? null;

        if ($title === '') {
            throw new InvalidAiOutputException('The Build needs a title.');
        }

        if ($summary === '') {
            throw new InvalidAiOutputException('The Build needs a summary.');
        }

        if (! in_array($level, Level::values(), true)) {
            throw new InvalidAiOutputException('The Build level is invalid.');
        }

        if (! is_array($steps) || $steps === []) {
            throw new InvalidAiOutputException('The Build needs at least one Step.');
        }

        $steps = array_slice(array_values($steps), 0, 8);
        $normalized = [];

        foreach ($steps as $index => $step) {
            if (! is_array($step)) {
                throw new InvalidAiOutputException('Step '.($index + 1).' is not valid.');
            }

            $stepTitle = mb_substr(trim((string) ($step['title'] ?? '')), 0, 160);
            $blocks = $step['blocks'] ?? null;

            if ($stepTitle === '') {
                throw new InvalidAiOutputException('Step '.($index + 1).' needs a title.');
            }

            if (! is_array($blocks)) {
                throw new InvalidAiOutputException('Step '.($index + 1).' needs blocks.');
            }

            $blocks = $this->prepareBlocks($blocks, $allowImages, $allowScreenshots);

            try {
                $blocks = BlockSchema::validateOrFail(
                    BlockSchema::normalize($blocks),
                    allowImagePlaceholders: $allowImages,
                );
            } catch (ValidationException $exception) {
                throw new InvalidAiOutputException(collect($exception->errors())->flatten()->first() ?? 'A block is invalid.');
            }

            if (! $this->endsWithRequiredCheckpoint($blocks)) {
                $checkpoint = BlockSchema::blank(BlockType::Checkpoint);
                $checkpoint['data']['prompt'] = 'What did you finish in this Step?';

                $blocks[] = $checkpoint;
            }

            if (collect($blocks)->every(fn (array $block): bool => ($block['type'] ?? null) === BlockType::Checkpoint->value)) {
                throw new InvalidAiOutputException('Step '.($index + 1).' needs a teaching block, not only a checkpoint.');
            }

            $normalized[] = [
                'title' => $stepTitle,
                'est_minutes' => max(1, (int) ($step['est_minutes'] ?? 10)),
                'blocks' => $blocks,
            ];
        }

        return [
            'title' => $title,
            'summary' => $summary,
            'level' => $level,
            'est_minutes' => max(1, (int) ($output['est_minutes'] ?? 60)),
            'steps' => $normalized,
        ];
    }

    /**
     * AI may suggest images, but it never supplies a file path or URL. Learner
     * Builds never receive image blocks or screenshot checkpoints.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, mixed>
     */
    private function prepareBlocks(array $blocks, bool $allowImages, bool $allowScreenshots): array
    {
        $blocks = array_map(function (mixed $block) use ($allowScreenshots): mixed {
            if (! $allowScreenshots
                && is_array($block)
                && ($block['type'] ?? null) === BlockType::Checkpoint->value
                && ($block['data']['kind'] ?? null) === 'screenshot') {
                $data = is_array($block['data'] ?? null) ? $block['data'] : [];
                $data['kind'] = 'reflect';

                return ['type' => BlockType::Checkpoint->value, 'data' => $data];
            }

            return $block;
        }, $blocks);

        $blocks = BlockSchema::sanitizeAiImageBlocks($blocks);

        return array_values(array_filter($blocks, function (mixed $block) use ($allowImages): bool {
            if (! is_array($block) || ($block['type'] ?? null) !== BlockType::Image->value) {
                return true;
            }

            if (! $allowImages) {
                return false;
            }

            $suggestion = trim((string) ($block['data']['suggestion'] ?? ''));

            return $suggestion !== '';
        }));
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function endsWithRequiredCheckpoint(array $blocks): bool
    {
        $last = end($blocks);

        return is_array($last)
            && ($last['type'] ?? null) === BlockType::Checkpoint->value
            && (bool) ($last['data']['required'] ?? false) === true;
    }
}
