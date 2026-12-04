<?php

namespace Database\Factories;

use App\Models\Build;
use App\Models\Course;
use App\Models\CourseItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseItem>
 */
class CourseItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'build_id' => Build::factory()->published(),
            'position' => 1,
        ];
    }
}
