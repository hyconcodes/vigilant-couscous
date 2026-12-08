<?php

namespace App\Actions\Showcases;

use App\Enums\Visibility;
use App\Models\Showcase;
use App\Support\Content\Slug;
use InvalidArgumentException;

final class SaveShowcaseDraft
{
    /**
     * @param  array{title?: string|null, summary_final?: string|null, challenges?: string|null, visibility?: string|null}  $data
     * @param  list<string>  $skills
     * @param  list<array{label: string, url: string}>  $evidenceLinks
     * @param  list<string>  $screenshots
     */
    public function handle(
        Showcase $showcase,
        array $data,
        array $skills,
        array $evidenceLinks,
        array $screenshots,
    ): Showcase {
        $title = trim((string) ($data['title'] ?? $showcase->title));
        $title = $title !== '' ? $title : $showcase->title;

        $slug = $showcase->isPublished()
            ? $showcase->slug
            : Slug::unique($title, 'showcases', $showcase->id);

        $visibility = $data['visibility'] ?? null;

        if ($visibility !== null && $visibility !== '' && Visibility::tryFrom($visibility) === null) {
            throw new InvalidArgumentException('Choose a valid Showcase visibility.');
        }

        $showcase->fill([
            'title' => $title,
            'slug' => $slug,
            'summary_final' => $data['summary_final'] ?? $showcase->summary_final,
            'challenges' => $data['challenges'] ?? $showcase->challenges,
            'skills' => array_values(array_unique(array_filter($skills))),
            'evidence_links' => array_values($evidenceLinks),
            'screenshots' => array_values(array_filter($screenshots)),
            'visibility' => $visibility !== '' ? $visibility : null,
        ])->save();

        return $showcase->refresh();
    }
}
