<?php

namespace App\Support\Http;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Small wrapper around the rate limiter for actions that run inside Livewire,
 * where route middleware cannot tell one action from another.
 *
 * Keys are hashed so emails never end up in the cache table in plain text.
 */
final class RateLimit
{
    /**
     * Seconds until the limit resets, or null when the identity is under it.
     */
    public static function remaining(string $bucket, string $identity): ?int
    {
        $key = self::key($bucket, $identity);

        if (! RateLimiter::tooManyAttempts($key, self::max($bucket))) {
            return null;
        }

        return RateLimiter::availableIn($key);
    }

    public static function hit(string $bucket, string $identity): void
    {
        RateLimiter::hit(self::key($bucket, $identity), self::decay($bucket));
    }

    public static function clear(string $bucket, string $identity): void
    {
        RateLimiter::clear(self::key($bucket, $identity));
    }

    /**
     * Throws a validation error when the identity is over the limit.
     */
    public static function guard(string $bucket, string $identity, string $field = 'email'): void
    {
        $seconds = self::remaining($bucket, $identity);

        if ($seconds === null) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'Too many attempts. Try again in '.$seconds.' seconds.',
        ]);
    }

    private static function key(string $bucket, string $identity): string
    {
        return 'limit:'.$bucket.':'.hash('sha256', $identity);
    }

    private static function max(string $bucket): int
    {
        return max(1, (int) config("limits.{$bucket}.attempts", 10));
    }

    private static function decay(string $bucket): int
    {
        return max(1, (int) config("limits.{$bucket}.decay", 60));
    }
}
