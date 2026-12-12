<?php

namespace App\Listeners;

use App\Actions\Auth\SendCreatePasswordLink;
use App\Events\ProfileCompleted;

class SendCreatePasswordLinkForCompletedProfile
{
    public function __construct(private readonly SendCreatePasswordLink $sendLink) {}

    public function handle(ProfileCompleted $event): void
    {
        $user = $event->user->fresh();
        $profile = $user?->profile()->firstOrCreate();

        if (! $user || ! $profile?->isComplete()) {
            return;
        }

        $this->sendLink->handle($user, true);
    }
}
