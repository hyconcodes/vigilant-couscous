<?php

namespace App\Ai\Agents;

use App\Ai\Agents\Concerns\DefinesBuildDraftSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class BuildDraftAgent implements Agent, HasStructuredOutput
{
    use DefinesBuildDraftSchema, Promptable;

    public function __construct(public readonly string $systemPrompt) {}

    public function instructions(): string
    {
        return $this->systemPrompt;
    }

    public function schema(JsonSchema $schema): array
    {
        return $this->buildDraftSchema($schema);
    }
}
