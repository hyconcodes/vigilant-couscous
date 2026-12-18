<?php

namespace App\Ai\Tasks;

use App\Ai\Agents\StepBlocksAgent;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\Concerns\FormatsTaskPrompt;
use App\Ai\Validators\StepBlocksValidator;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

class PublisherRewriteTask implements AiTask
{
    use FormatsTaskPrompt;

    public function __construct(private readonly bool $allowImages = true) {}

    public function kind(): AiGenerationKind
    {
        return AiGenerationKind::PublisherRewrite;
    }

    public function agent(): Agent
    {
        return new StepBlocksAgent($this->noviceSystemPrompt('step-blocks.system.md'));
    }

    public function prompt(array $input): string
    {
        return "Rewrite this Step's blocks using the publisher's instruction.\n\n".$this->context($input);
    }

    public function validate(array $output): array
    {
        return app(StepBlocksValidator::class)->validate($output, $this->allowImages);
    }
}
