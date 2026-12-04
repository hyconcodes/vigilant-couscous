<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Course;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishCourse
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Course $course): Course
    {
        $errors = $this->checklist->forCourse($course);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $course->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $course->published_at ?? now(),
        ])->save();

        return $course->refresh();
    }
}
