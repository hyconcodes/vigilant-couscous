<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAuditEntry;
use App\Enums\Role;
use App\Events\ProfileCompleted;
use App\Jobs\DownloadAvatar;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ResolveGoogleUser
{
    public function __construct(
        private readonly GenerateUsername $usernames,
        private readonly LinkSocialAccount $linkAccount,
        private readonly RecordAuditEntry $audit,
    ) {}

    /**
     * @param  array{provider_user_id: string, email: string, email_verified: bool, name?: string|null, avatar_url?: string|null}  $google
     * @return array{user: User, created: bool}
     */
    public function handle(array $google): array
    {
        $email = mb_strtolower(trim($google['email']));
        $verified = (bool) $google['email_verified'];

        $social = SocialAccount::query()
            ->where('provider', 'google')
            ->where('provider_user_id', $google['provider_user_id'])
            ->first();

        if ($social) {
            $user = $social->user;

            if (! $user) {
                throw ValidationException::withMessages([
                    'google' => 'That Google account is no longer connected to a Praxcamp account.',
                ]);
            }

            if ($user->isBanned()) {
                throw ValidationException::withMessages([
                    'google' => 'This account is not available. Contact support if you need help.',
                ]);
            }

            $social->forceFill(['email' => $email])->save();
            $this->dispatchAvatarRefresh($user, $google['avatar_url'] ?? null);
            event(new ProfileCompleted($user));

            return ['user' => $user, 'created' => false];
        }

        $existing = User::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->first();

        if ($existing) {
            if (! $verified) {
                throw ValidationException::withMessages([
                    'google' => 'Google did not confirm this email address. Sign in with your email and password instead.',
                ]);
            }

            if ($existing->isBanned()) {
                throw ValidationException::withMessages([
                    'google' => 'This account is not available. Contact support if you need help.',
                ]);
            }

            if ($existing->email_verified_at === null) {
                DB::transaction(function () use ($existing, $google, $email): void {
                    $existing->forceFill([
                        'password' => null,
                        'password_set_at' => null,
                        'email_verified_at' => now(),
                    ])->save();

                    $this->linkAccount->handle($existing, [
                        'provider' => 'google',
                        'provider_user_id' => $google['provider_user_id'],
                        'email' => $email,
                        'email_verified' => true,
                    ], true);

                    $this->audit->handle(null, 'auth.google.linked_unverified', $existing, [
                        'email' => $email,
                    ]);
                });

                $existing->refresh();
            } else {
                $this->linkAccount->handle($existing, [
                    'provider' => 'google',
                    'provider_user_id' => $google['provider_user_id'],
                    'email' => $email,
                    'email_verified' => true,
                ]);
            }

            $this->dispatchAvatarRefresh($existing, $google['avatar_url'] ?? null);
            event(new ProfileCompleted($existing));

            return ['user' => $existing, 'created' => false];
        }

        if (! $verified) {
            throw ValidationException::withMessages([
                'google' => 'Google did not confirm this email address. Use your email and password instead.',
            ]);
        }

        $created = false;
        $name = trim((string) ($google['name'] ?? ''));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            try {
                $user = DB::transaction(function () use ($google, $email, $name): User {
                    $user = User::query()->create([
                        'name' => $name,
                        'username' => $this->usernames->handle($email),
                        'email' => $email,
                        'email_verified_at' => now(),
                        'password' => null,
                        'password_set_at' => null,
                        'role' => Role::Learner,
                    ]);

                    $user->profile()->create([
                        'terms_accepted_at' => now(),
                        'terms_version' => config('legal.terms_version'),
                    ]);

                    $this->linkAccount->handle($user, [
                        'provider' => 'google',
                        'provider_user_id' => $google['provider_user_id'],
                        'email' => $email,
                        'email_verified' => true,
                    ], true);

                    return $user;
                });

                $created = true;

                break;
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 4) {
                    throw $exception;
                }
            }
        }

        if (! isset($user)) {
            throw new \RuntimeException('Could not create the Google account.');
        }

        $this->dispatchAvatarRefresh($user, $google['avatar_url'] ?? null, true);
        event(new ProfileCompleted($user));

        return ['user' => $user, 'created' => $created];
    }

    private function dispatchAvatarRefresh(User $user, ?string $avatarUrl, bool $force = false): void
    {
        if (! $avatarUrl) {
            return;
        }

        $user->loadMissing('profile');
        $source = $user->profile?->avatar_source;

        if ($force || $source === 'google') {
            DownloadAvatar::dispatch($user->id, $avatarUrl);
        }
    }
}
