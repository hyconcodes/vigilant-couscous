<?php

namespace App\Actions\Ai;

use App\Ai\AiQuota;
use App\Ai\PromptSafety;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Jobs\RunAiGeneration;
use App\Models\AiGeneration;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class QueueAiGeneration
{
    public function __construct(
        private readonly PromptSafety $safety,
        private readonly AiQuota $quota,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(User $user, AiGenerationKind $kind, array $input, ?Model $subject = null): AiGeneration
    {
        $this->safety->assertSafe($input);
        $this->quota->assertAvailable($user, $kind);

        if ($kind->quotaGroup() === 'publisher_assist' && ! $user->role->canPublish()) {
            throw ValidationException::withMessages([
                'ai' => 'Only approved mentors can use publisher AI assist.',
            ]);
        }

        $rateKey = 'ai-generation:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateKey, 8)) {
            throw ValidationException::withMessages([
                'ai' => 'Too many AI requests. Wait a minute and try again.',
            ]);
        }

        RateLimiter::hit($rateKey, 60);

        $generation = AiGeneration::query()->create([
            'user_id' => $user->id,
            'kind' => $kind,
            'input' => $input,
            'status' => AiGenerationStatus::Queued,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
        ]);

        RunAiGeneration::dispatch($generation->id);

        return $generation->refresh();
    }
}
