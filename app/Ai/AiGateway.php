<?php

namespace App\Ai;

use App\Ai\Contracts\AiTask;

interface AiGateway
{
    /**
     * Run a structured AI task and return validated output.
     *
     * @param  array<string, mixed>  $input
     */
    public function run(AiTask $task, array $input): AiResult;
}
