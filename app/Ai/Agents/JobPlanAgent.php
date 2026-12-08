<?php

namespace App\Ai\Agents;

use App\Ai\Agents\Concerns\DefinesBuildDraftSchema;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class JobPlanAgent implements Agent, HasStructuredOutput
{
    use DefinesBuildDraftSchema, Promptable;

    public function __construct(public readonly string $systemPrompt) {}

    public function instructions(): string
    {
        return $this->systemPrompt;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'summary' => $schema->string()->required(),
            'skills' => $schema->array()->items($schema->string())->required(),
            'output_type' => $schema->string()->enum(['build', 'path', 'playlist'])->required(),
            'builds' => $schema->array()
                ->items($schema->object(fn (JsonSchema $schema) => $this->buildDraftSchema($schema)))
                ->required(),
            'phases' => $schema->array()
                ->items($schema->object(fn (JsonSchema $schema) => [
                    'title' => $schema->string()->required(),
                    'description' => $schema->string(),
                    'build_indexes' => $schema->array()->items($schema->integer())->required(),
                ])),
        ];
    }
}
