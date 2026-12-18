<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class StepBlocksAgent implements Agent, HasStructuredOutput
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
            'blocks' => $schema->array()
                ->items($schema->object(fn (JsonSchema $schema) => [
                    'type' => $schema->string()->enum(['text', 'code', 'callout', 'checkpoint', 'image'])->required(),
                    'data' => $schema->object(fn (JsonSchema $schema) => [
                        'markdown' => $schema->string(),
                        'language' => $schema->string(),
                        'filename' => $schema->string(),
                        'code' => $schema->string(),
                        'tone' => $schema->string()->enum(['tip', 'note', 'warning']),
                        'kind' => $schema->string()->enum(['reflect', 'short_answer', 'link', 'confirm', 'screenshot']),
                        'prompt' => $schema->string(),
                        'required' => $schema->boolean(),
                        'suggestion' => $schema->string(),
                        'alt' => $schema->string(),
                        'caption' => $schema->string(),
                    ])->required(),
                ]))
                ->required(),
        ];
    }
}
