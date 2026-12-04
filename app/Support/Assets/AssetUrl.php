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

        try {
            return Storage::disk(self::DISK)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }
}
