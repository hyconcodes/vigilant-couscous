<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasskeyChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $passkeyName,
        public readonly bool $added,
        public readonly ?string $ip = null,
        public readonly ?string $device = null,
        public readonly ?string $occurredAt = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->added
                ? 'A passkey was added to your Praxcamp account'
                : 'A passkey was removed from your Praxcamp account')
            ->view('mail.passkey-changed', [
                'added' => $this->added,
                'passkeyName' => $this->passkeyName,
                'ip' => $this->ip,
                'device' => $this->device,
                'occurredAt' => $this->occurredAt,
            ]);
    }
}
