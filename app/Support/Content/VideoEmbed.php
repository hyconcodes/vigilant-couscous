<?php

namespace App\Support\Content;

final class VideoEmbed
{
    public static function provider(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $parts['host']) ?? '');
        $path = $parts['path'] ?? '';

        if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            return self::youtubeId($host, $path, $parts['query'] ?? null) ? 'youtube' : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            return self::vimeoId($path) ? 'vimeo' : null;
        }

        return null;
    }

    public static function embedUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $parts['host']) ?? '');
        $path = $parts['path'] ?? '';
        $query = $parts['query'] ?? null;

        if (in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            $id = self::youtubeId($host, $path, $query);

            return $id ? 'https://www.youtube-nocookie.com/embed/'.$id : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true)) {
            $id = self::vimeoId($path);

            return $id ? 'https://player.vimeo.com/video/'.$id : null;
        }

        return null;
    }

    public static function thumbnailUrl(string $url): ?string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts) || empty($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^www\./', '', $parts['host']) ?? '');

        if (! in_array($host, ['youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            return null;
        }

        $id = self::youtubeId($host, $parts['path'] ?? '', $parts['query'] ?? null);

        return $id ? 'https://i.ytimg.com/vi/'.$id.'/hqdefault.jpg' : null;
    }

    public static function label(string $url): ?string
    {
        return match (self::provider($url)) {
            'youtube' => 'YouTube',
            'vimeo' => 'Vimeo',
            default => null,
        };
    }

    private static function youtubeId(string $host, string $path, ?string $query): ?string
    {
        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } else {
            parse_str((string) $query, $params);
            $id = $params['v'] ?? null;

            if (! $id) {
                $segments = array_values(array_filter(explode('/', trim($path, '/'))));
                $id = in_array($segments[0] ?? null, ['shorts', 'embed', 'live'], true)
                    ? ($segments[1] ?? null)
                    : null;
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{6,}$/', $id) ? $id : null;
    }

    private static function vimeoId(string $path): ?string
    {
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        $id = end($segments);

        return is_string($id) && ctype_digit($id) ? $id : null;
    }
}
