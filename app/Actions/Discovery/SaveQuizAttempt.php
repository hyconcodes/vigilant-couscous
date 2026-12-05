<?php

namespace App\Actions\Discovery;

use App\Models\Path;
use App\Models\QuizAttempt;
use App\Models\User;

final class SaveQuizAttempt
{
    /**
     * @param  array<string, mixed>  $answers
     */
    public function handle(User $user, array $answers, ?Path $recommendedPath = null): QuizAttempt
    {
        return QuizAttempt::query()->create([
            'user_id' => $user->id,
            'answers' => $answers,
            'recommended_path_id' => $recommendedPath?->id,
            'completed_at' => now(),
        ]);
    }
}
