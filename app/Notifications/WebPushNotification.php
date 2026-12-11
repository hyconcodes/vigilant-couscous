<?php

namespace App\Notifications;

use App\Support\Notifications\NotificationPreferences;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class WebPushNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $body,
        public readonly string $url,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return NotificationPreferences::allows($notifiable, $this->type)
            ? [WebPushChannel::class]
            : [];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $platform = app(PlatformSettings::class);

        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon($platform->appIconUrl(192))
            ->badge($platform->appIconUrl(32))
            ->data(['url' => $this->url])
            ->options(['TTL' => 3600]);
    }
}
