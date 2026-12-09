<?php

namespace App\Support\Notifications;

use App\Models\User;
use App\Notifications\WebPushNotification;

final class PushNotifier
{
    public function send(User $user, string $type, string $title, string $body, string $url): void
    {
        if (! NotificationPreferences::allows($user, $type)) {
            return;
        }

        $user->notify(new WebPushNotification($type, $title, $body, $url));
    }
}
