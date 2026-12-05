<?php

namespace App\Support\Content;

use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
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

    /**
     * @return list<string>
     */
    public function forPlaylist(Playlist $playlist): array
    {
        $errors = [];

        if (trim($playlist->title) === '') {
            $errors[] = 'Add a title.';
        }

        if (trim($playlist->summary) === '') {
            $errors[] = 'Add a summary.';
        }

        $items = $playlist->items()->with('itemable')->get();

        if ($items->isEmpty()) {
            $errors[] = 'Add at least one Build or Course.';
        }

        foreach ($items as $item) {
            if ($item->itemable?->status !== BuildStatus::Published) {
                $errors[] = 'Playlist item "'.($item->itemable?->title ?? 'Unknown').'" is not published.';
            }
        }

        if ($playlist->access === AccessType::Paid && ! $playlist->prices()->exists()) {
            $errors[] = 'Add at least one price (NGN or USD).';
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    public function forPath(Path $path): array
    {
        $errors = [];

        if (trim($path->title) === '') {
            $errors[] = 'Add a title.';
        }

        if (trim($path->summary) === '') {
            $errors[] = 'Add a summary.';
        }

        if (trim($path->goal) === '') {
            $errors[] = 'Add a goal.';
        }

        if (! $path->topic_id) {
            $errors[] = 'Choose a topic.';
        }

        $phases = $path->phases()->with('items.itemable')->get();

        if ($phases->isEmpty()) {
            $errors[] = 'Add at least one phase.';
        }

        $itemCount = 0;

        foreach ($phases as $phase) {
            $label = 'Phase "'.$phase->title.'"';

            if ($phase->items->isEmpty()) {
                $errors[] = $label.' needs at least one item.';
            }

            foreach ($phase->items as $item) {
                $itemCount++;

                if ($item->itemable?->status !== BuildStatus::Published) {
                    $errors[] = $label.' item "'.($item->itemable?->title ?? 'Unknown').'" is not published.';
                }
            }
        }

        if ($itemCount === 0) {
            $errors[] = 'Add at least one Build, Course or Playlist.';
        }

        if ($path->access === AccessType::Paid && ! $path->prices()->exists()) {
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
