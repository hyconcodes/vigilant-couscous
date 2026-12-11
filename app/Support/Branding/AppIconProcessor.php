<?php

namespace App\Support\Branding;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class AppIconProcessor
{
    public const DISK = 'r2';

    private const BRAND_INDIGO = [75, 63, 224];

    /**
     * @return array{
     *     pwa_icon_512: string,
     *     pwa_icon_192: string,
     *     favicon_32: string,
     *     apple_touch_icon: string,
     *     maskable_icon: string
     * }
     */
    public function store(UploadedFile $file): array
    {
        $contents = file_get_contents($file->getRealPath());
        $source = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $source instanceof GdImage) {
            throw new RuntimeException('The app icon could not be read. Upload a PNG, JPG or WebP image.');
        }

        $stamp = now()->format('YmdHis').'-'.Str::lower(Str::random(6));
        $paths = [];

        try {
            $paths['pwa_icon_512'] = $this->storePng($source, 512, 0, "branding/icons/{$stamp}-icon-512.png");
            $paths['pwa_icon_192'] = $this->storePng($source, 192, 0, "branding/icons/{$stamp}-icon-192.png");
            $paths['favicon_32'] = $this->storePng($source, 32, 0, "branding/icons/{$stamp}-favicon-32.png");
            $paths['apple_touch_icon'] = $this->storePng($source, 180, 0.8, "branding/icons/{$stamp}-apple-touch.png");
            $paths['maskable_icon'] = $this->storePng($source, 512, 0.8, "branding/icons/{$stamp}-maskable-512.png");
        } finally {
            imagedestroy($source);
        }

        return $paths;
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            Storage::disk(self::DISK)->delete($path);
        } catch (\Throwable) {
            // A leftover generated icon is harmless.
        }
    }

    private function storePng(GdImage $source, int $size, float $padding, string $path): string
    {
        $canvas = imagecreatetruecolor($size, $size);

        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('The app icon could not be generated.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        if ($padding > 0) {
            [$r, $g, $b] = self::BRAND_INDIGO;
            imagefilledrectangle($canvas, 0, 0, $size, $size, imagecolorallocate($canvas, $r, $g, $b));
            $inner = (int) round($size * (1 - $padding));
            $offset = (int) round(($size - $inner) / 2);
            imagecopyresampled($canvas, $source, $offset, $offset, 0, 0, $inner, $inner, imagesx($source), imagesy($source));
        } else {
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));
        }

        ob_start();
        imagepng($canvas, null, 6);
        $binary = ob_get_clean();
        imagedestroy($canvas);

        if ($binary === false || $binary === '') {
            throw new RuntimeException('The app icon could not be encoded.');
        }

        if (! Storage::disk(self::DISK)->put($path, $binary)) {
            throw new RuntimeException('The app icon could not be stored.');
        }

        return $path;
    }
}
