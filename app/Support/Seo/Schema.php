<?php

namespace App\Support\Seo;

use App\Models\Build;
use App\Models\Course;
use App\Models\Showcase;
use App\Support\PlatformSettings;

final class Schema
{
    /**
     * @return array<string, mixed>
     */
    public static function course(Build|Course $item, string $url): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $item->title,
            'description' => $item->summary,
            'url' => $url,
            'provider' => [
                '@type' => 'Organization',
                'name' => app(PlatformSettings::class)->name(),
                'url' => rtrim((string) config('app.url'), '/'),
            ],
            'isAccessibleForFree' => false,
            'isPartOf' => [
                '@type' => 'Product',
                'name' => app(PlatformSettings::class)->name().' pass',
                'url' => route('pricing'),
            ],
        ];

        if ($item->coverUrl()) {
            $schema['image'] = $item->coverUrl();
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function showcase(Showcase $showcase, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $showcase->title,
            'description' => $showcase->summary_final,
            'url' => $url,
            'author' => [
                '@type' => 'Person',
                'name' => $showcase->user->name,
                'url' => route('portfolio.show', $showcase->user->username),
            ],
            'datePublished' => $showcase->published_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $platform = app(PlatformSettings::class);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $platform->name(),
            'url' => url('/'),
            'logo' => $platform->ogImageUrl(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(): array
    {
        $platform = app(PlatformSettings::class);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $platform->name(),
            'url' => url('/'),
        ];
    }

    /**
     * @param  list<array{q: string, a: string}>  $items
     * @return array<string, mixed>
     */
    public static function faq(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ], $items),
        ];
    }
}
