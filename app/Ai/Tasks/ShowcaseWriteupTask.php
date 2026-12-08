<?php

namespace App\Ai\Tasks;

use App\Ai\Agents\ShowcaseWriteupAgent;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\Concerns\FormatsTaskPrompt;
use App\Ai\Validators\ShowcaseWriteupValidator;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

class ShowcaseWriteupTask implements AiTask
{
    use FormatsTaskPrompt;

    public function kind(): AiGenerationKind
    {
        return AiGenerationKind::ShowcaseWriteup;
    }

    public function agent(): Agent
    {
        return new ShowcaseWriteupAgent($this->systemPrompt('showcase-writeup.system.md'));
    }

    public function prompt(array $input): string
    {
        return $this->context($input);
    }

    public function validate(array $output): array
    {
        return app(ShowcaseWriteupValidator::class)->validate($output);
    }
}
