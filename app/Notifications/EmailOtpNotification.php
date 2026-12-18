<?php

namespace App\Notifications;

use App\Actions\Auth\EmailOtpService;
use App\Enums\OtpPurpose;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly OtpPurpose $purpose,
        public readonly string $code,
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
            ->subject($this->purpose->subject())
            ->view('mail.otp', [
                'code' => $this->code,
                'purpose' => $this->purpose,
                'expiresMinutes' => EmailOtpService::EXPIRES_MINUTES,
            ]);
    }
}
