<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Str;
use RuntimeException;

class GenerateUsername
{
    /**
     * @var list<string>
     */
    private const RESERVED = [
        'admin', 'administrator', 'support', 'praxcamp', 'studio', 'api', 'www',
        'help', 'root', 'staff', 'mod', 'moderator', 'system', 'billing',
        'security', 'team', 'owner', 'login', 'register', 'settings', 'account',
        'accounts', 'mail', 'email', 'contact', 'legal', 'terms', 'privacy',
    ];

    public function handle(string $email): string
    {
        $local = Str::lower(trim(Str::before($email, '@')));
        $local = Str::before($local, '+');
        $local = str_replace(['.', '-'], '_', $local);
        $local = preg_replace('/[^a-z0-9_]/', '', $local) ?? '';
        $local = trim($local, '_');
        $local = mb_substr($local, 0, 20);

        if ($local === '' || self::isReserved($local)) {
            $local = 'user';
        }

        if (mb_strlen($local) < 3) {
            $local = str_pad($local, 3, '_');
        }

        return $this->available($local);
    }

    public static function isReserved(string $username): bool
    {
        return in_array(mb_strtolower($username), self::RESERVED, true);
    }

    private function available(string $base): string
    {
        if (! User::query()->where('username', $base)->exists()) {
            return $base;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = (string) random_int(10, 9999);
            $candidate = mb_substr($base, 0, 20 - mb_strlen($suffix)).$suffix;

            if (! in_array($candidate, self::RESERVED, true)
                && ! User::query()->where('username', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new RuntimeException('Could not generate a unique username.');
    }
}
