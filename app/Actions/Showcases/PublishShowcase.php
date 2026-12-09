<?php

namespace App\Actions\Showcases;

use App\Actions\Community\RecordActivity;
use App\Enums\ActivityType;
use App\Enums\ShowcaseStatus;
use App\Enums\Visibility;
use App\Models\Showcase;
use App\Support\Content\Slug;
use App\Support\Notifications\PushNotifier;
use Illuminate\Validation\ValidationException;

final class PublishShowcase
{
    public function __construct(
        private readonly RecordActivity $activity,
        private readonly PushNotifier $push,
    ) {}

    public function handle(Showcase $showcase): Showcase
    {
        $errors = [];

        if (trim($showcase->title) === '') {
            $errors[] = 'Add a title.';
        }

        if (trim((string) $showcase->summary_final) === '') {
            $errors[] = 'Write a summary of what you built.';
        }

        if ($showcase->visibility === null) {
            $errors[] = 'Choose who can see this Showcase.';
        }

        if (! $showcase->build?->isCompletedBy($showcase->user)) {
            $errors[] = 'Finish every Step in the Build first.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['publish' => $errors]);
        }

        if ($showcase->visibility === null || ! in_array($showcase->visibility, Visibility::cases(), true)) {
            throw ValidationException::withMessages(['visibility' => 'Choose who can see this Showcase.']);
        }

        $showcase->forceFill([
            'status' => ShowcaseStatus::Published,
            'slug' => Slug::unique($showcase->title, 'showcases', $showcase->id),
            'published_at' => $showcase->published_at ?? now(),
        ])->save();

        $showcase->loadMissing('user');
        $this->activity->handle($showcase->user, ActivityType::ShowcasePublished, $showcase);

        $url = route('portfolio.showcase', [
            'user' => $showcase->user->username,
            'showcase' => $showcase,
        ]);

        if ($showcase->isPubliclyListed()) {
            foreach ($showcase->user->followers()->get() as $follower) {
                $this->push->send(
                    $follower,
                    'showcase_published',
                    'New Showcase',
                    $showcase->user->name.' published a Showcase.',
                    $url,
                );
            }
        }

        return $showcase->refresh();
    }
}
