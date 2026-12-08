<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class ShowcaseWriteupAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    public function __construct(public readonly string $systemPrompt) {}

    public function instructions(): string
    {
        return $this->systemPrompt;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'summary' => $schema->string()->required(),
            'skills' => $schema->array()->items($schema->string())->required(),
            'challenges' => $schema->string()->required(),
        ];
    }
}
