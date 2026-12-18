<?php

namespace App\Ai\Agents\Concerns;

use Illuminate\Contracts\JsonSchema\JsonSchema;

trait DefinesBuildDraftSchema
{
    /**
     * @return array<string, mixed>
     */
    protected function buildDraftSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'summary' => $schema->string()->required(),
            'level' => $schema->string()->enum(['beginner', 'intermediate', 'advanced'])->required(),
            'est_minutes' => $schema->integer()->required(),
            'steps' => $schema->array()
                ->items($schema->object(fn (JsonSchema $schema) => [
                    'title' => $schema->string()->required(),
                    'est_minutes' => $schema->integer()->required(),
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
                ]))
                ->required(),
        ];
    }
}
