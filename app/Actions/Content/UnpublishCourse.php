<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Course;

final class UnpublishCourse
{
    public function handle(Course $course): Course
    {
        $course->forceFill(['status' => BuildStatus::Unpublished])->save();

        return $course->refresh();
    }
}
