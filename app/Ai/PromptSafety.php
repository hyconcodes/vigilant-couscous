<?php

namespace App\Ai;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

final class PromptSafety
{
    /**
     * @var list<string>
     */
    private const BLOCKED = [
        '/\b(build|create|write|make|deploy) (a |an )?(ransomware|keylogger|botnet|malware|virus)\b/i',
        '/\bphishing (kit|page|site|email template)\b/i',
        '/\b(steal|harvest) (passwords|credentials|accounts)\b/i',
        '/\bhack (someone|an account|a person|into)\b/i',
        '/\bbypass (security|authentication|paywall)\b/i',
        '/\bddos (a |an |someone|server|site)\b/i',
        '/\bcarding\b/i',
        '/\bmedical diagnosis\b/i',
        '/\blegal advice\b/i',
        '/\bfinancial advice\b/i',
        '/\btax evasion\b/i',
    ];

    /**
     * @param  array<string, mixed>  $input
     */
    public function assertSafe(array $input): void
    {
        $text = collect(Arr::flatten($input))
            ->filter(fn ($value): bool => is_string($value))
            ->implode(' ');

        foreach (self::BLOCKED as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                throw ValidationException::withMessages([
                    'ai' => 'That request goes beyond safe, educational scope. Describe the project you want to learn to build.',
                ]);
            }
        }
    }
}
