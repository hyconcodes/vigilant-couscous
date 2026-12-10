<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Course;
use App\Models\User;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishCourse
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Course $course, ?User $actor = null): Course
    {
        $errors = $this->checklist->forCourse($course);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $actor ??= auth()->user();
        $needsReview = $actor !== null && ! $actor->isSuperadmin();

        $course->forceFill([
            'status' => $needsReview ? BuildStatus::PendingReview : BuildStatus::Published,
            'published_at' => $needsReview ? $course->published_at : ($course->published_at ?? now()),
            'submitted_at' => $needsReview ? now() : null,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ])->save();

        return $course->refresh();
    }
}
