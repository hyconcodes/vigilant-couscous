<?php

namespace App\Mail;

use App\Models\AdminEmail;
use App\Support\Content\MarkdownRenderer;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminBroadcastEmail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly AdminEmail $campaign,
        public readonly ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), app(PlatformSettings::class)->name()),
            subject: $this->campaign->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin-broadcast',
            with: [
                'campaign' => $this->campaign,
                'recipientName' => $this->recipientName,
                'bodyHtml' => MarkdownRenderer::toHtml($this->campaign->body_markdown),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return collect($this->campaign->attachments ?? [])
            ->filter(fn (array $attachment): bool => isset($attachment['path'], $attachment['name']))
            ->map(fn (array $attachment): Attachment => Attachment::fromStorageDisk('r2', $attachment['path'])
                ->as($attachment['name'])
                ->withMime($attachment['mime'] ?? 'application/octet-stream'))
            ->values()
            ->all();
    }
}
