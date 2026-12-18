<?php

namespace App\Ai\Tasks;

use App\Ai\Agents\BuildDraftAgent;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\Concerns\FormatsTaskPrompt;
use App\Ai\Validators\BuildDraftValidator;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

class PublisherBuildTask implements AiTask
{
    use FormatsTaskPrompt;

    public function __construct(
        private readonly bool $allowImages = true,
        private readonly bool $allowScreenshots = true,
    ) {}

    public function kind(): AiGenerationKind
    {
        return AiGenerationKind::PublisherDraft;
    }

    public function agent(): Agent
    {
        return new BuildDraftAgent($this->noviceSystemPrompt('build-draft-publisher.system.md'));
    }

    public function prompt(array $input): string
    {
        return $this->context($input);
    }

    public function validate(array $output): array
    {
        return app(BuildDraftValidator::class)->validate($output, $this->allowImages, $this->allowScreenshots);
    }
}
