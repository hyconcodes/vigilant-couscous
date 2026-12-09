<?php

namespace App\Actions\Mentor;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\MentorApplicationStatus;
use App\Enums\Role;
use App\Models\MentorApplication;
use App\Models\User;
use App\Support\Notifications\PushNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApproveMentorApplication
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
                'status' => MentorApplicationStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'note' => $note,
            ])->save();

            $applicant = $application->user;
            $applicant->forceFill(['role' => Role::Mentor])->save();

            $this->audit->handle($reviewer, 'mentor_application.approved', $application, [
                'applicant_id' => $applicant->id,
                'note' => $note,
            ]);

            return $application->refresh();
        });

        $this->push->send(
            $application->user,
            'mentor_application',
            'Mentor application approved',
            'You can now open Studio.',
            route('studio.dashboard'),
        );

        return $application;
    }
}
