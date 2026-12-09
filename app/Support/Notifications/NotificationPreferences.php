<?php

namespace App\Support\Notifications;

use App\Models\Profile;
use App\Models\User;

final class NotificationPreferences
{
    /**
     * @var array<string, bool>
     */
    private const DEFAULTS = [
        'comment_reply' => true,
        'question_answer' => true,
        'new_follower' => true,
        'sale_made' => true,
        'purchase_receipt' => true,
        'withdrawal_status' => true,
        'mentor_application' => true,
        'showcase_published' => true,
    ];

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'comment_reply' => 'Replies to my comments',
            'question_answer' => 'Answers to my questions',
            'new_follower' => 'New followers',
            'sale_made' => 'Sales made',
            'purchase_receipt' => 'Purchase receipts',
            'withdrawal_status' => 'Withdrawal status',
            'mentor_application' => 'Mentor application result',
            'showcase_published' => 'Showcases from people I follow',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        return self::DEFAULTS;
    }

    /**
     * @return array<string, bool>
     */
    public static function for(?User $user): array
    {
        $stored = $user?->profile?->notification_preferences ?? [];

        return array_merge(self::DEFAULTS, is_array($stored) ? $stored : []);
    }

    public static function allows(User $user, string $key): bool
    {
        if (! array_key_exists($key, self::DEFAULTS)) {
            return false;
        }

        return self::for($user)[$key] === true;
    }

    /**
     * @param  array<string, bool>  $preferences
     */
    public static function save(User $user, array $preferences): void
    {
        $profile = $user->profile()->firstOrCreate();

        $clean = [];

        foreach (self::DEFAULTS as $key => $default) {
            $clean[$key] = (bool) ($preferences[$key] ?? $default);
        }

        $profile->forceFill(['notification_preferences' => $clean])->save();
    }

    public static function reset(Profile $profile): void
    {
        $profile->forceFill(['notification_preferences' => null])->save();
    }
}
