<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DownloadAvatar implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly int $userId,
        public readonly string $avatarUrl,
    ) {}

    public function handle(): void
    {
        $user = User::query()->find($this->userId);

        if (! $user) {
            return;
        }

        $user->loadMissing('profile');
        $profile = $user->profile()->firstOrCreate();

        if ($profile->avatar_source !== null && $profile->avatar_source !== 'google') {
            return;
        }

        $response = $this->fetch($this->avatarUrl);
        $body = $response->body();

        if (strlen($body) > 2 * 1024 * 1024) {
            throw new RuntimeException('The Google avatar is larger than 2 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body);

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('The Google avatar is not a supported image.');
        }

        $source = @imagecreatefromstring($body);

        if (! $source) {
            throw new RuntimeException('The Google avatar could not be read.');
        }

        $size = 256;
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $srcX = (int) (($width - $side) / 2);
        $srcY = (int) (($height - $side) / 2);

        $canvas = imagecreatetruecolor($size, $size);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $size, $size, $side, $side);

        ob_start();
        imagewebp($canvas, null, 82);
        $binary = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        if (! is_string($binary) || $binary === '') {
            throw new RuntimeException('The Google avatar could not be encoded.');
        }

        $path = 'avatars/'.$user->id.'.webp';
        Storage::disk('public')->put($path, $binary);

        $profile->forceFill([
            'avatar_path' => $path,
            'avatar_source' => 'google',
        ])->save();
    }

    private function fetch(string $url): Response
    {
        for ($redirect = 0; $redirect <= 3; $redirect++) {
            $this->assertSafeUrl($url);

            $response = Http::withOptions([
                'allow_redirects' => false,
                'verify' => true,
            ])->timeout(15)->get($url);

            if (! $response->redirect()) {
                if (! $response->successful()) {
                    throw new RuntimeException('The Google avatar could not be downloaded.');
                }

                return $response;
            }

            $location = $response->header('Location');

            if (! is_string($location) || $location === '') {
                throw new RuntimeException('The Google avatar redirect had no location.');
            }

            $url = $this->absoluteUrl($url, $location);
        }

        throw new RuntimeException('The Google avatar redirected too many times.');
    }

    private function absoluteUrl(string $base, string $location): string
    {
        if (str_starts_with($location, 'https://')) {
            return $location;
        }

        $parts = parse_url($base);

        if (str_starts_with($location, '//')) {
            return 'https:'.$location;
        }

        if (str_starts_with($location, '/')) {
            return 'https://'.$parts['host'].$location;
        }

        return 'https://'.$parts['host'].'/'.ltrim($location, '/');
    }

    private function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);

        if (($parts['scheme'] ?? null) !== 'https') {
            throw new RuntimeException('The Google avatar must use HTTPS.');
        }

        if (isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && $parts['port'] !== 443)) {
            throw new RuntimeException('The Google avatar URL is not allowed.');
        }

        $host = mb_strtolower((string) ($parts['host'] ?? ''));

        if ($host !== 'googleusercontent.com' && ! str_ends_with($host, '.googleusercontent.com')) {
            throw new RuntimeException('The avatar host is not allowed.');
        }

        $addresses = gethostbynamel($host) ?: [];
        $aaaa = dns_get_record($host, DNS_AAAA) ?: [];

        foreach ($aaaa as $record) {
            if (isset($record['ipv6']) && is_string($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        if ($addresses === []) {
            throw new RuntimeException('The Google avatar host could not be resolved.');
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new RuntimeException('The Google avatar host is not public.');
            }
        }
    }
}
