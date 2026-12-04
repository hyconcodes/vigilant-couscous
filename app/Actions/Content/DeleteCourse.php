<?php

namespace App\Actions\Content;

use App\Models\Course;

final class DeleteCourse
{
    public function handle(Course $course): void
    {
        $course->delete();
    }
}
