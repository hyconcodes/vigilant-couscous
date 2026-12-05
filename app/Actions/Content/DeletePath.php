<?php

namespace App\Actions\Content;

use App\Models\Path;

final class DeletePath
{
    public function handle(Path $path): void
    {
        $path->delete();
    }
}
