<?php

namespace App\Listeners;

use App\Actions\Audit\RecordAuditEntry;
use App\Models\User;
use App\Notifications\PasskeyChangedNotification;
use Illuminate\Support\Str;
use Laravel\Passkeys\Events\PasskeyRegistered;

class SendPasskeyRegisteredEmail
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    public function handle(PasskeyRegistered $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $this->audit->handle($event->user, 'security.passkey_added', $event->user, [
            'name' => $event->passkey->name,
        ]);

        $event->user->notify(new PasskeyChangedNotification(
            passkeyName: $event->passkey->name,
            added: true,
            ip: request()->ip(),
            device: Str::limit((string) request()->userAgent(), 120),
            occurredAt: now()->toDayDateTimeString(),
        ));
    }
}
