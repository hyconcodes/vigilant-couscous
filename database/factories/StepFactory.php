<?php

namespace Database\Factories;

use App\Enums\BlockType;
use App\Models\Build;
use App\Models\Step;
use App\Support\Content\BlockSchema;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Step>
 */
class StepFactory extends Factory
{
    public function definition(): array
    {
        $text = BlockSchema::blank(BlockType::Text);
        $text['data']['markdown'] = fake()->paragraph();

        $checkpoint = BlockSchema::blank(BlockType::Checkpoint);
        $checkpoint['data']['prompt'] = 'What did you do in this Step?';

        return [
            'build_id' => Build::factory(),
            'position' => 1,
            'title' => Str::title(fake()->words(3, true)),
            'est_minutes' => fake()->numberBetween(5, 15),
            'is_free_preview' => false,
            'blocks' => [$text, $checkpoint],
        ];
    }
}
