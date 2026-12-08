<?php

namespace App\Ai;

final class AiResult
{
    /**
     * @param  array<string, mixed>  $output
     */
    public function __construct(
        public readonly array $output,
        public readonly ?string $model,
        public readonly ?string $provider,
        public readonly ?int $tokensIn,
        public readonly ?int $tokensOut,
        public readonly int $latencyMs,
    ) {}
}
