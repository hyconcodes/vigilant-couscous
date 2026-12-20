<?php

namespace App\Support\Assets;

use Illuminate\Support\Facades\Storage;

final class AssetUrl
{
    public const DISK = 'r2';

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $base = config('filesystems.disks.r2.url');

        // Build public CDN URLs directly. Asking the S3 client for a URL can
        // trigger a region lookup that blocks a page render for many seconds.
        if (is_string($base) && $base !== '') {
            return rtrim($base, '/').'/'.ltrim($path, '/');
        }

        try {
            return Storage::disk(self::DISK)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }
}
