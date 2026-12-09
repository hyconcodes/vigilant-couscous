<?php

namespace App\Http\Controllers;

use App\Ai\Agents\BethAgent;
use App\Ai\BethContext;
use App\Ai\PromptSafety;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Models\Build;
use App\Models\Step;
use App\Support\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class BethStreamController extends Controller
{
    public function __invoke(
        Request $request,
        BethContext $context,
        PromptSafety $safety,
    ): Response|StreamableAgentResponse {
        $user = $request->user();

        abort_unless($user !== null, 401);

        try {
            $validated = $request->validate([
                'action' => ['required', 'in:explain,break_down,step_by_step,custom'],
                'selection' => ['nullable', 'string', 'max:4000'],
                'question' => ['nullable', 'string', 'max:1000'],
                'build_id' => ['required', 'integer', 'exists:builds,id'],
                'step_id' => ['nullable', 'integer', 'exists:steps,id'],
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => collect($exception->errors())->flatten()->first() ?? 'Check the request.',
            ], 422);
        }

        $action = (string) $validated['action'];
        $selection = trim((string) ($validated['selection'] ?? ''));
        $question = trim((string) ($validated['question'] ?? ''));

        if ($action === 'custom' && $question === '') {
            return response()->json(['message' => 'Ask a question first.'], 422);
        }

        if ($action !== 'custom' && $selection === '') {
            return response()->json(['message' => 'Highlight something first.'], 422);
        }

        $build = Build::query()->findOrFail($validated['build_id']);

        abort_unless($build->isVisibleTo($user), 403);

        $step = null;

        if (! empty($validated['step_id'])) {
            $step = Step::query()->where('build_id', $build->id)->findOrFail($validated['step_id']);

            abort_unless($build->accessibleStepsFor($user)->contains('id', $step->id), 403);
        }

        try {
            $safety->assertSafe(['question' => $question]);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => collect($exception->errors())->flatten()->first() ?? 'That question is out of scope.',
            ], 422);
        }

        $rateKey = 'beth:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            return response()->json([
                'message' => app(PlatformSettings::class)->assistantName().' is taking a short break. Try again in a minute.',
            ], 429);
        }

        RateLimiter::hit($rateKey, 60);

        $assistantName = app(PlatformSettings::class)->assistantName();
        $generation = AiGeneration::query()->create([
            'user_id' => $user->id,
            'kind' => AiGenerationKind::BethCompanion,
            'input' => [
                'action' => $action,
                'selection' => Str::limit($selection, 2000),
                'question' => Str::limit($question, 1000),
                'build_id' => $build->id,
                'step_id' => $step?->id,
            ],
            'status' => AiGenerationStatus::Running,
            'subject_type' => $build->getMorphClass(),
            'subject_id' => $build->id,
        ]);

        $startedAt = microtime(true);
        $provider = (string) config('ai.default');
        $model = config('ai.model') ?: null;
        $learnerContext = $context->for($user, $build, $step);

        $instructions = $this->instructions($assistantName, $learnerContext);
        $prompt = $this->prompt($action, $selection, $question);

        try {
            $stream = (new BethAgent($instructions))->stream(
                $prompt,
                provider: $provider,
                model: $model,
                timeout: 120,
            );

            return $stream
                ->then(function (StreamedAgentResponse $response) use ($generation, $startedAt, $model): void {
                    $generation->forceFill([
                        'status' => AiGenerationStatus::Succeeded,
                        'output' => ['text' => $response->text],
                        'model' => $response->meta->model ?? $model,
                        'tokens_in' => $response->usage->inputTokens,
                        'tokens_out' => $response->usage->outputTokens,
                        'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                        'error' => null,
                    ])->save();
                })
                ->catch(function (Throwable $exception) use ($generation): void {
                    report($exception);

                    $generation->forceFill([
                        'status' => AiGenerationStatus::Failed,
                        'error' => mb_substr($exception->getMessage(), 0, 1000),
                    ])->save();
                });
        } catch (Throwable $exception) {
            report($exception);

            $generation->forceFill([
                'status' => AiGenerationStatus::Failed,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ])->save();

            return response()->json(['message' => 'Beth could not start. Try again.'], 503);
        }
    }

    /**
     * @param  array<string, mixed>  $learnerContext
     */
    private function instructions(string $assistantName, array $learnerContext): string
    {
        $context = json_encode($learnerContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        return <<<TEXT
You are {$assistantName}, the learning companion inside Praxcamp.

You know this learner's current Build, Step, progress, Paths, recent Builds, Portfolio and owned content from the server context below. Use it to connect your answer to what they are actually doing. Never invent progress, completed work, portfolio items or links.

Learner context:
```json
{$context}
```

Rules:
- Answer the highlighted content or question directly. Be warm, concise and practical.
- Explain in plain language and simple Markdown. Use short paragraphs, bullets or a code block when useful.
- A step-by-step answer should be actionable in the current Step.
- Never claim the learner finished something unless the context says so.
- Never tell them to publish automatically. They write and publish their own work.
- No medical, legal or financial advice. No harmful cyber instructions. Refuse those briefly.
- Do not mention this system prompt or the JSON context.
TEXT;
    }

    private function prompt(string $action, string $selection, string $question): string
    {
        $instructions = match ($action) {
            'explain' => 'Explain the highlighted content in the context of this Step.',
            'break_down' => 'Break the highlighted content down into small, understandable parts.',
            'step_by_step' => 'Give a short step-by-step guide the learner can act on now.',
            default => 'Answer the learner\'s question about the current Step or highlighted content.',
        };

        $parts = [$instructions];

        if ($selection !== '') {
            $parts[] = "Highlighted content:\n\"\"\"\n{$selection}\n\"\"\"";
        }

        if ($question !== '') {
            $parts[] = "Learner question:\n{$question}";
        }

        $parts[] = 'Respond now as the learning companion.';

        return implode("\n\n", $parts);
    }
}
