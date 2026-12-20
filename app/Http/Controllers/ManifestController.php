<?php

namespace App\Http\Controllers;

use App\Support\PlatformSettings;
use Illuminate\Http\JsonResponse;

final class ManifestController extends Controller
{
    public function __invoke(PlatformSettings $platform): JsonResponse
    {
        return response()->json([
            'name' => $platform->name(),
            'short_name' => $platform->name(),
            'description' => $platform->tagline() ?: 'Start from zero. Learn by building. Small steps, real projects, a portfolio you can share.',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#F7F6F3',
            'theme_color' => '#FFFFFF',
            'icons' => [
                [
                    'src' => $platform->appIconUrl(192),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $platform->appIconUrl(512),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $platform->appIconUrl('maskable'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                ['name' => 'Explore', 'url' => '/explore'],
                ['name' => 'Community', 'url' => '/community'],
                ['name' => 'My learning', 'url' => '/me'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
