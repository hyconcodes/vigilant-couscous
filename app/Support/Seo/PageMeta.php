<?php

namespace App\Support\Seo;

use App\Support\PlatformSettings;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

final class PageMeta
{
    /**
     * @param  array<string, mixed>|null  $schema
     */
    public static function share(
        string $title,
        string $description,
        string $robots = 'index, follow',
        ?string $image = null,
        string $type = 'website',
        ?array $schema = null,
    ): void {
        $description = Str::limit(trim((string) preg_replace('/\s+/', ' ', $description)), 160);
        $canonical = self::canonical();

        View::share([
            'brandName' => app(PlatformSettings::class)->name(),
            'pageTitle' => $title,
            'pageDescription' => $description,
            'ogTitle' => $title,
            'ogDescription' => $description,
            'ogType' => $type,
            'ogImage' => $image ?? app(PlatformSettings::class)->ogImageUrl(),
            'ogUrl' => $canonical,
            'canonicalUrl' => $canonical,
            'robots' => $robots,
            'schemaJson' => $schema === null
                ? null
                : json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
        ]);
    }

    public static function canonical(): string
    {
        $base = rtrim((string) (config('app.url') ?: url('/')), '/');
        $path = trim(request()->path(), '/');

        return $path === '' ? $base.'/' : $base.'/'.$path;
    }
}
