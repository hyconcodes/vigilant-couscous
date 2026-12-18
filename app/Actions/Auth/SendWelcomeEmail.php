<?php

namespace App\Actions\Auth;

use App\Mail\WelcomeToPraxcamp;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class SendWelcomeEmail
{
    public function handle(User $user, ?string $goal = null): void
    {
        if (! $user->email_verified_at || $user->welcome_email_sent_at) {
            return;
        }

        Mail::to($user->email)->queue(new WelcomeToPraxcamp($user, $goal));

        $user->forceFill(['welcome_email_sent_at' => now()])->save();
    }
}
