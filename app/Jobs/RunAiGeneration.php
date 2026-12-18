<?php

namespace App\Jobs;

use App\Actions\Ai\ApplyShowcaseWriteup;
use App\Actions\Ai\ApplyStepBlocks;
use App\Actions\Ai\CreateAiBuildDraft;
use App\Actions\Ai\CreateJobPlan;
use App\Ai\AiGateway;
use App\Ai\AiGenerationException;
use App\Ai\Contracts\AiTask;
use App\Ai\Tasks\JobPlanTask;
use App\Ai\Tasks\LearnerBuildTask;
use App\Ai\Tasks\PublisherBuildTask;
use App\Ai\Tasks\PublisherRewriteTask;
use App\Ai\Tasks\PublisherStepBlocksTask;
use App\Ai\Tasks\ShowcaseWriteupTask;
use App\Enums\AccessType;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Enums\BuildOrigin;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Showcase;
use App\Models\Step;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunAiGeneration implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public int $generationId) {}

    public function handle(AiGateway $gateway): void
    {
        $generation = AiGeneration::query()->find($this->generationId);

        if (! $generation || $generation->isFinished()) {
            return;
        }

        $generation->forceFill(['status' => AiGenerationStatus::Running])->save();

        try {
            $result = $gateway->run($this->taskFor($generation), $generation->input);
            $subject = $this->apply($generation, $result->output);

            $generation->forceFill([
                'status' => AiGenerationStatus::Succeeded,
                'output' => array_filter([
                    'build_id' => $subject instanceof Build ? $subject->id : null,
                    'path_id' => $subject instanceof Path ? $subject->id : null,
                    'playlist_id' => $subject instanceof Playlist ? $subject->id : null,
                    'step_id' => $subject instanceof Step ? $subject->id : null,
                    'showcase_id' => $subject instanceof Showcase ? $subject->id : null,
                    'data' => $result->output,
                ], fn ($value): bool => $value !== null),
                'model' => $result->model,
                'tokens_in' => $result->tokensIn,
                'tokens_out' => $result->tokensOut,
                'latency_ms' => $result->latencyMs,
                'error' => null,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
            ])->save();
        } catch (Throwable $exception) {
            report($exception);

            $generation->forceFill([
                'status' => AiGenerationStatus::Failed,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ])->save();
        }
    }

    private function taskFor(AiGeneration $generation): AiTask
    {
        return match ($generation->kind) {
            AiGenerationKind::LearnerBuild => new LearnerBuildTask,
            AiGenerationKind::JobPlan => new JobPlanTask((string) ($generation->input['output_type'] ?? 'path')),
            AiGenerationKind::PublisherDraft => new PublisherBuildTask($this->suggestImages($generation)),
            AiGenerationKind::ShowcaseWriteup => new ShowcaseWriteupTask,
            AiGenerationKind::PublisherStepBlocks => new PublisherStepBlocksTask($this->suggestImages($generation)),
            AiGenerationKind::PublisherRewrite => new PublisherRewriteTask($this->suggestImages($generation)),
            default => throw new AiGenerationException('Unknown AI generation kind.'),
        };
    }

    private function suggestImages(AiGeneration $generation): bool
    {
        return (bool) ($generation->input['suggest_images'] ?? true);
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function apply(AiGeneration $generation, array $output): ?object
    {
        return match ($generation->kind) {
            AiGenerationKind::LearnerBuild => $this->createBuild($generation, $output, BuildOrigin::AiLearner),
            AiGenerationKind::JobPlan => $this->createJobPlan($generation, $output),
            AiGenerationKind::PublisherDraft => $this->createBuild($generation, $output, BuildOrigin::Mentor),
            AiGenerationKind::ShowcaseWriteup => $this->applyShowcase($generation, $output),
            AiGenerationKind::PublisherStepBlocks,
            AiGenerationKind::PublisherRewrite => $this->applyStep($generation, $output),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function createJobPlan(AiGeneration $generation, array $output): Build|Path|Playlist
    {
        return app(CreateJobPlan::class)->handle(
            $generation->user,
            $output,
            (int) ($generation->input['topic_id'] ?? 0),
            (string) ($generation->input['level'] ?? 'beginner'),
        );
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function createBuild(AiGeneration $generation, array $output, BuildOrigin $origin): Build
    {
        $access = AccessType::tryFrom((string) ($generation->input['access'] ?? '')) ?? AccessType::Free;

        return app(CreateAiBuildDraft::class)->handle(
            $generation->user,
            $output,
            (int) ($generation->input['topic_id'] ?? 0),
            $origin,
            $access,
        );
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function applyShowcase(AiGeneration $generation, array $output): Showcase
    {
        /** @var Showcase|null $showcase */
        $showcase = $generation->subject;

        if (! $showcase && isset($generation->input['showcase_id'])) {
            $showcase = Showcase::query()->find($generation->input['showcase_id']);
        }

        if (! $showcase) {
            throw new AiGenerationException('The Showcase for this write-up no longer exists.');
        }

        if ($showcase->user_id !== $generation->user_id) {
            throw new AiGenerationException('This Showcase does not belong to you.');
        }

        return app(ApplyShowcaseWriteup::class)->handle($showcase, $output);
    }

    /**
     * @param  array<string, mixed>  $output
     */
    private function applyStep(AiGeneration $generation, array $output): Step
    {
        /** @var Step|null $step */
        $step = $generation->subject;

        if (! $step && isset($generation->input['step_id'])) {
            $step = Step::query()->find($generation->input['step_id']);
        }

        if (! $step) {
            throw new AiGenerationException('The Step for this assist no longer exists.');
        }

        $step->loadMissing('build');

        if ($step->build?->owner_id !== $generation->user_id) {
            throw new AiGenerationException('This Step does not belong to you.');
        }

        return app(ApplyStepBlocks::class)->handle($step, $output['blocks'] ?? []);
    }
}
