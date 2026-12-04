<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishBuild
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Build $build): Build
    {
        $errors = $this->checklist->forBuild($build);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $build->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $build->published_at ?? now(),
        ])->save();

        return $build->refresh();
    }
}
