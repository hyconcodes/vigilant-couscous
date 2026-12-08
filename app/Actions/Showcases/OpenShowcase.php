<?php

namespace App\Actions\Showcases;

use App\Enums\ShowcaseStatus;
use App\Models\Build;
use App\Models\Showcase;
use App\Models\User;
use App\Support\Content\Slug;

final class OpenShowcase
{
    public function handle(User $user, Build $build): Showcase
    {
        return Showcase::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'build_id' => $build->id,
            ],
            [
                'slug' => Slug::unique($build->title.' showcase', 'showcases'),
                'title' => $build->title,
                'status' => ShowcaseStatus::Draft,
                'skills' => [],
                'evidence_links' => [],
                'screenshots' => [],
            ],
        );
    }
}
