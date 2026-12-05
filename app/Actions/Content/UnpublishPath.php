<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Path;

final class UnpublishPath
{
    public function handle(Path $path): Path
    {
        $path->forceFill(['status' => BuildStatus::Unpublished])->save();

        return $path->refresh();
    }
}
