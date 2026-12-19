<?php

namespace App\Mail;

use App\Models\BugReport;
use App\Support\PlatformSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BugReportSubmitted extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly BugReport $report) {}

    public function envelope(): Envelope
    {
        $platform = app(PlatformSettings::class);

        return new Envelope(
            from: new Address(config('mail.from.address'), $platform->name()),
            subject: 'Bug report: '.$this->report->subject,
            replyTo: [$this->report->user?->email ?? config('mail.from.address')],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.bug-report',
            with: [
                'report' => $this->report,
                'adminUrl' => route('admin.bugs.show', $this->report),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
