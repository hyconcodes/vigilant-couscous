<?php

namespace App\Actions\Content;

use App\Enums\BuildStatus;
use App\Models\Build;

final class UnpublishBuild
{
    public function handle(Build $build): Build
    {
        $build->forceFill(['status' => BuildStatus::Unpublished])->save();

        return $build->refresh();
    }
}
