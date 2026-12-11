<?php

namespace App\Ai\Tasks;

use App\Ai\Agents\BuildDraftAgent;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\Concerns\FormatsTaskPrompt;
use App\Ai\Validators\BuildDraftValidator;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

class LearnerBuildTask implements AiTask
{
    use FormatsTaskPrompt;

    public function kind(): AiGenerationKind
    {
        return AiGenerationKind::LearnerBuild;
    }

    public function agent(): Agent
    {
        return new BuildDraftAgent($this->noviceSystemPrompt('build-draft-learner.system.md'));
    }

    public function prompt(array $input): string
    {
        return $this->context($input);
    }

    public function validate(array $output): array
    {
        return app(BuildDraftValidator::class)->validate($output);
    }
}
