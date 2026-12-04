<?php

namespace App\Actions\Content;

use App\Models\Build;

final class DeleteBuild
{
    public function handle(Build $build): void
    {
        $build->delete();
    }
}
