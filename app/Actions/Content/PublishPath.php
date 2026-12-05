<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Path;
use App\Support\Content\PublishChecklist;
use Illuminate\Validation\ValidationException;

final class PublishPath
{
    public function __construct(private readonly PublishChecklist $checklist) {}

    public function handle(Path $path): Path
    {
        $errors = $this->checklist->forPath($path);

        if ($errors !== []) {
            throw ValidationException::withMessages(['checklist' => $errors]);
        }

        $path->forceFill([
            'status' => BuildStatus::Published,
            'published_at' => $path->published_at ?? now(),
        ])->save();

        return $path->refresh();
    }
}
