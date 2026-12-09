<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SaleMade extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly User $publisher,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(PlatformSettings::class)->name()),
            subject: 'You made a sale on Praxcamp',
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.sale-made');
    }
}
