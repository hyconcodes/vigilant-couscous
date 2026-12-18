<?php

namespace App\Listeners;

use App\Actions\Auth\SendPasswordSetupCode;
use App\Events\ProfileCompleted;
use Illuminate\Validation\ValidationException;

class SendPasswordSetupCodeForCompletedProfile
{
    public function __construct(private readonly SendPasswordSetupCode $sendCode) {}

    public function handle(ProfileCompleted $event): void
    {
        $user = $event->user->fresh();
        $profile = $user?->profile()->firstOrCreate();

        if (! $user || ! $profile?->isComplete() || $user->hasPassword()) {
            return;
        }

        try {
            $this->sendCode->handle($user, true);
        } catch (ValidationException) {
            // A recent code is still valid; the learner can use that one.
        }
    }
}
