<?php

namespace App\Actions\Auth;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Validation\ValidationException;

final class LinkSocialAccount
{
    /**
     * @param  array{provider: string, provider_user_id: string, email: string}  $account
     */
    public function handle(User $user, array $account, bool $requireVerifiedEmail = false): SocialAccount
    {
        if ($requireVerifiedEmail && ! $account['email_verified']) {
            throw ValidationException::withMessages([
                'google' => 'Google did not confirm this email address, so it cannot be connected.',
            ]);
        }

        $existing = SocialAccount::query()
            ->where('provider', $account['provider'])
            ->where('provider_user_id', $account['provider_user_id'])
            ->first();

        if ($existing && $existing->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'google' => 'This Google account is already connected to another Praxcamp account.',
            ]);
        }

        return SocialAccount::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'provider' => $account['provider'],
            ],
            [
                'provider_user_id' => $account['provider_user_id'],
                'email' => mb_strtolower($account['email']),
            ],
        );
    }
}
