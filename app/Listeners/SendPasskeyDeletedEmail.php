<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\PasskeyChangedNotification;
use Illuminate\Support\Str;
use Laravel\Passkeys\Events\PasskeyDeleted;

class SendPasskeyDeletedEmail
{
    public function handle(PasskeyDeleted $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $event->user->notify(new PasskeyChangedNotification(
            passkeyName: $event->passkey->name,
            added: false,
            ip: request()->ip(),
            device: Str::limit((string) request()->userAgent(), 120),
            occurredAt: now()->toDayDateTimeString(),
        ));
    }
}
