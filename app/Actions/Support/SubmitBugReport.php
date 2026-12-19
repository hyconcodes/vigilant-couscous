<?php

namespace App\Actions\Support;

use App\Actions\Audit\RecordAuditEntry;
use App\Mail\BugReportSubmitted;
use App\Models\BugReport;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores a bug report from a learner and notifies the support inbox.
 */
final class SubmitBugReport
{
    public function __construct(private readonly RecordAuditEntry $audit) {}

    /**
     * @param  array{subject: string, description: string, error_output?: string|null, page_url?: string|null, user_agent?: string|null}  $data
     */
    public function handle(User $user, array $data, ?UploadedFile $screenshot = null): BugReport
    {
        $path = null;

        if ($screenshot !== null) {
            $stored = $screenshot->store('bug-reports/'.$user->id, 'local');

            if (! is_string($stored) || $stored === '') {
                throw ValidationException::withMessages([
                    'screenshot' => 'The screenshot could not be saved. Please try again.',
                ]);
            }

            $path = $stored;
        }

        $report = BugReport::query()->create([
            'user_id' => $user->id,
            'subject' => trim($data['subject']),
            'description' => trim($data['description']),
            'error_output' => filled($data['error_output'] ?? null) ? trim((string) $data['error_output']) : null,
            'page_url' => filled($data['page_url'] ?? null) ? mb_substr((string) $data['page_url'], 0, 2048) : null,
            'user_agent' => filled($data['user_agent'] ?? null) ? mb_substr((string) $data['user_agent'], 0, 512) : null,
            'screenshot_path' => $path,
        ]);

        $this->audit->handle($user, 'bug.reported', $report, ['subject' => $report->subject]);

        $this->notifySupport($report);

        return $report;
    }

    private function notifySupport(BugReport $report): void
    {
        $email = app(PlatformSettings::class)->contactEmail() ?? config('legal.contact_email');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($email)->queue(new BugReportSubmitted($report));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
