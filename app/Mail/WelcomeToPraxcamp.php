<?php

namespace App\Mail;

use App\Models\Path;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeToPraxcamp extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly ?string $goal = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(PlatformSettings::class)->name()),
            subject: 'Welcome to '.app(PlatformSettings::class)->name().', '.($this->user->name ?: 'there'),
        );
    }

    public function content(): Content
    {
        $zeroPath = Path::query()->published()->where('slug', Path::ZERO_SLUG)->first();

        return new Content(
            view: 'mail.welcome',
            with: [
                'user' => $this->user,
                'goal' => $this->goal,
                'exploreUrl' => route('explore'),
                'zeroPathUrl' => $zeroPath ? route('paths.show', $zeroPath) : null,
            ],
        );
    }
}
