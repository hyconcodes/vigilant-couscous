<?php

namespace App\Ai;

use App\Ai\Contracts\AiTask;
use App\Support\PlatformSettings;

final class LaravelAiGateway implements AiGateway
{
    public function __construct(private readonly PlatformSettings $settings) {}

    public function run(AiTask $task, array $input): AiResult
    {
        $this->settings->applyAiConfig();

        $provider = (string) config('ai.default');
        $model = config('ai.model') ?: null;
        $attempts = 0;
        $lastError = null;

        while ($attempts < 2) {
            $attempts++;
            $prompt = $task->prompt($input);

            if ($lastError !== null) {
                $prompt .= "\n\nYour previous response was invalid: {$lastError}. Return valid JSON that matches the schema exactly.";
            }

            $startedAt = microtime(true);
            $response = $task->agent()->prompt(
                $prompt,
                provider: $provider,
                model: $model,
                timeout: 120,
            );
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            try {
                $output = $task->validate($response->structured);

                return new AiResult(
                    output: $output,
                    model: $response->meta->model ?? $model,
                    provider: $response->meta->provider ?? $provider,
                    tokensIn: $response->usage->inputTokens,
                    tokensOut: $response->usage->outputTokens,
                    latencyMs: $latencyMs,
                );
            } catch (InvalidAiOutputException $exception) {
                $lastError = $exception->getMessage();
            }
        }

        throw new AiGenerationException('The AI returned invalid output after a retry: '.$lastError);
    }
}
