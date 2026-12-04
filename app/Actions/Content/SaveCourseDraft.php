<?php

namespace App\Actions\Content;

use App\Enums\AccessType;
use App\Enums\Level;
use App\Models\Course;
use App\Models\CourseItem;
use App\Support\Content\Slug;
use Illuminate\Support\Facades\DB;

final class SaveCourseDraft
{
    /**
     * @param  array{title?: string, slug?: string, summary?: string|null, intro?: string|null, level?: string|null, topic_id?: int, access?: string|null, cover_path?: string|null}  $data
     * @param  array<int, int>  $buildIds
     */
    public function handle(Course $course, array $data, array $buildIds): Course
    {
        return DB::transaction(function () use ($course, $data, $buildIds): Course {
            $title = trim((string) ($data['title'] ?? $course->title));
            $title = $title !== '' ? $title : $course->title;

            $slug = $course->isPublished()
                ? $course->slug
                : Slug::unique(
                    trim((string) ($data['slug'] ?? '')) !== '' ? $data['slug'] : $title,
                    'courses',
                    $course->id,
                );

            $course->fill([
                'title' => $title,
                'slug' => $slug,
                'summary' => trim((string) ($data['summary'] ?? $course->summary)),
                'intro' => $data['intro'] ?? $course->intro,
                'level' => Level::tryFrom($data['level'] ?? '') ?? $course->level ?? Level::Beginner,
                'topic_id' => (int) ($data['topic_id'] ?? $course->topic_id),
                'access' => AccessType::tryFrom($data['access'] ?? '') ?? $course->access ?? AccessType::Free,
                'cover_path' => $data['cover_path'] ?? $course->cover_path,
            ])->save();

            $buildIds = array_values(array_unique(array_map('intval', $buildIds)));

            $course->items()->whereNotIn('build_id', $buildIds)->delete();

            foreach ($buildIds as $position => $buildId) {
                CourseItem::query()->updateOrCreate(
                    ['course_id' => $course->id, 'build_id' => $buildId],
                    ['position' => $position + 1],
                );
            }

            return $course->refresh()->load('items.build');
        });
    }
}
