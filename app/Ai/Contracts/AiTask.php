<?php

namespace App\Ai\Contracts;

use App\Ai\InvalidAiOutputException;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

interface AiTask
{
    public function kind(): AiGenerationKind;

    public function agent(): Agent;

    /**
     * @param  array<string, mixed>  $input
     */
    public function prompt(array $input): string;

    /**
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     *
     * @throws InvalidAiOutputException
     */
    public function validate(array $output): array;
}
