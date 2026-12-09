<?php

namespace App\Support\Community;

use App\Enums\ActivityType;
use App\Models\Activity;
use App\Models\Build;
use App\Models\Showcase;
use App\Models\User;
use Illuminate\Support\Collection;

final class CommunityFeed
{
    /**
     * @return Collection<int, Activity>
     */
    public function for(?User $viewer, int $limit = 30): Collection
    {
        $query = Activity::query()
            ->with(['user', 'subject'])
            ->latest()
            ->limit($limit * 3);

        if ($viewer) {
            $userIds = $viewer->following()->pluck('users.id')->push($viewer->id)->all();
            $query->whereIn('user_id', $userIds);
        }

        return $query->get()
            ->filter(fn (Activity $activity): bool => $this->isVisible($activity, $viewer))
            ->take($limit)
            ->values();
    }

    private function isVisible(Activity $activity, ?User $viewer): bool
    {
        $subject = $activity->subject;

        if (! $subject) {
            return false;
        }

        return match ($activity->type) {
            ActivityType::BuildCompleted => $subject instanceof Build && $subject->isVisibleTo($viewer),
            ActivityType::ShowcasePublished => $subject instanceof Showcase
                && ($subject->isPubliclyListed() || ($viewer !== null && $subject->user_id === $viewer->id)),
            default => false,
        };
    }
}
