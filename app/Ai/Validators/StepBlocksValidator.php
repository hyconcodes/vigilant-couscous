<?php

namespace App\Ai\Validators;

use App\Ai\InvalidAiOutputException;
use App\Enums\BlockType;
use App\Support\Content\BlockSchema;
use Illuminate\Validation\ValidationException;

final class StepBlocksValidator
{
    /**
     * @param  array<string, mixed>  $output
     * @return array{blocks: list<array<string, mixed>>}
     */
    public function validate(array $output): array
    {
        $blocks = $output['blocks'] ?? null;

        if (! is_array($blocks) || $blocks === []) {
            throw new InvalidAiOutputException('The Step needs at least one block.');
        }

        try {
            $blocks = BlockSchema::validateOrFail(BlockSchema::normalize($blocks));
        } catch (ValidationException $exception) {
            throw new InvalidAiOutputException(collect($exception->errors())->flatten()->first() ?? 'A block is invalid.');
        }

        $last = end($blocks);

        if (! is_array($last)
            || ($last['type'] ?? null) !== BlockType::Checkpoint->value
            || (bool) ($last['data']['required'] ?? false) !== true) {
            $checkpoint = BlockSchema::blank(BlockType::Checkpoint);
            $checkpoint['data']['prompt'] = 'What did you finish in this Step?';
            $blocks[] = $checkpoint;
        }

        if (collect($blocks)->every(fn (array $block): bool => ($block['type'] ?? null) === BlockType::Checkpoint->value)) {
            throw new InvalidAiOutputException('The Step needs a teaching block, not only a checkpoint.');
        }

        return ['blocks' => $blocks];
    }
}
