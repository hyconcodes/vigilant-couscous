<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;

class BethAgent implements Agent
{
    use Promptable;

    public function __construct(public readonly string $systemPrompt) {}

    public function instructions(): string
    {
        return $this->systemPrompt;
    }
}
