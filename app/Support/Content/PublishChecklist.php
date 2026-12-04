<?php

namespace App\Support\Content;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Step;

final class PublishChecklist
{
    /**
     * @return list<string>
     */
    public function forBuild(Build $build): array
    {
        $errors = [];

        if (trim($build->title) === '') {
            $errors[] = 'Add a title.';
        }

        if (trim($build->summary) === '') {
            $errors[] = 'Add a summary.';
        }

        if (! $build->topic_id) {
            $errors[] = 'Choose a topic.';
        }

        $steps = $build->steps()->get();

        if ($steps->isEmpty()) {
            $errors[] = 'Add at least one Step.';
        }

        foreach ($steps as $step) {
            $label = 'Step "'.$step->title.'"';

            if (empty($step->blocks)) {
                $errors[] = $label.' needs at least one block.';

                continue;
            }

            foreach (BlockSchema::errors($step->blocks) as $blockError) {
                $errors[] = $label.': '.$blockError;
            }

            if (! $this->endsWithRequiredCheckpoint($step)) {
                $errors[] = $label.' must end with a required Checkpoint.';
            }
        }

        if ($build->access === AccessType::Paid && ! $build->prices()->exists()) {
            $errors[] = 'Add at least one price (NGN or USD).';
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    public function forCourse(Course $course): array
    {
        $errors = [];

        if (trim($course->title) === '') {
            $errors[] = 'Add a title.';
        }

        if (trim($course->summary) === '') {
            $errors[] = 'Add a summary.';
        }

        if (! $course->topic_id) {
            $errors[] = 'Choose a topic.';
        }

        $items = $course->items()->with('build')->get();

        if ($items->isEmpty()) {
            $errors[] = 'Add at least one Build.';
        }

        foreach ($items as $item) {
            if ($item->build?->status !== BuildStatus::Published) {
                $errors[] = 'Build "'.($item->build?->title ?? 'Unknown').'" is not published.';
            }
        }

        if ($course->access === AccessType::Paid && ! $course->prices()->exists()) {
            $errors[] = 'Add at least one price (NGN or USD).';
        }

        return $errors;
    }

    private function endsWithRequiredCheckpoint(Step $step): bool
    {
        $last = collect($step->blocks ?? [])->last();

        return is_array($last)
            && ($last['type'] ?? null) === 'checkpoint'
            && (bool) ($last['data']['required'] ?? false);
    }
}
