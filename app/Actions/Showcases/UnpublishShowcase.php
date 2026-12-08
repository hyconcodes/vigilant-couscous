<?php

namespace App\Actions\Showcases;

use App\Enums\ShowcaseStatus;
use App\Models\Showcase;

final class UnpublishShowcase
{
    public function handle(Showcase $showcase): Showcase
    {
        $showcase->forceFill([
            'status' => ShowcaseStatus::Draft,
            'published_at' => null,
        ])->save();

        return $showcase->refresh();
    }
}
