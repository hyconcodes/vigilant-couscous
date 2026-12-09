<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderReceipt extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(PlatformSettings::class)->name()),
            subject: 'Your Praxcamp receipt #'.$this->order->id,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-receipt');
    }
}
