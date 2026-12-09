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
            'isAccessibleForFree' => $item->isFree(),
        ];

        if ($item->isPaid() && ($price = $item->priceFor())) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => number_format($price->amount_minor / 100, 2, '.', ''),
                'priceCurrency' => $price->currency->value,
                'availability' => 'https://schema.org/InStock',
                'url' => $url,
            ];
        }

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
}
