<?php

namespace App\Actions\Mentor;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\MentorApplicationStatus;
use App\Models\MentorApplication;
use App\Models\User;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RejectMentorApplication
{
    public function __construct(
        private readonly RecordAuditEntry $audit,
        private readonly PushNotifier $push,
    ) {}

    public function handle(MentorApplication $application, User $reviewer, ?string $note = null): MentorApplication
    {
        $application = DB::transaction(function () use ($application, $reviewer, $note): MentorApplication {
            $application = MentorApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->getKey());

            if (! $application->isPending()) {
                throw ValidationException::withMessages([
                    'application' => 'This application has already been reviewed.',
                ]);
            }

            $application->forceFill([
                'status' => MentorApplicationStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            $this->audit->handle($reviewer, 'mentor_application.rejected', $application, [
                'applicant_id' => $application->user_id,
                'note' => $note,
            ]);

            return $application->refresh();
        });

        $this->push->send(
            $application->user,
            'mentor_application',
            'Mentor application reviewed',
            'Your mentor application was reviewed.',
            route('mentor.apply'),
        );

        return $application;
    }
}
