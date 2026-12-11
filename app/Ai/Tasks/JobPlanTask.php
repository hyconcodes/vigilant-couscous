<?php

namespace App\Ai\Tasks;

use App\Ai\Agents\JobPlanAgent;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\Concerns\FormatsTaskPrompt;
use App\Ai\Validators\JobPlanValidator;
use App\Enums\AiGenerationKind;
use Laravel\Ai\Contracts\Agent;

class JobPlanTask implements AiTask
{
    use FormatsTaskPrompt;

    public function __construct(private readonly string $outputType = 'path') {}

    public function kind(): AiGenerationKind
    {
        return AiGenerationKind::JobPlan;
    }

    public function agent(): Agent
    {
        return new JobPlanAgent($this->noviceSystemPrompt('job-plan.system.md'));
    }

    public function prompt(array $input): string
    {
        return "Design a plan from this job description. The required output type is {$this->outputType}.\n\n".$this->context($input);
    }

    public function validate(array $output): array
    {
        return app(JobPlanValidator::class)->validate($output, $this->outputType);
    }
}
