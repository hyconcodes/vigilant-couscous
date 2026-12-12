<?php

namespace App\Actions\Profile;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class UpdateProfile
{
    /**
     * @param  array{name: string, username: string, email: string, country: string, headline?: string|null, bio?: string|null, links?: array<int, array{label: string, url: string}>|null, mentor_bio?: string|null}  $data
     */
    public function handle(User $user, array $data): Profile
    {
        return DB::transaction(function () use ($user, $data): Profile {
            $emailChanged = Str::lower($data['email']) !== $user->email;
            $usernameChanged = Str::lower($data['username']) !== $user->username;

            if ($usernameChanged && $user->username_changed_at !== null) {
                throw ValidationException::withMessages([
                    'username' => 'You can only change your username once.',
                ]);
            }

            $user->fill([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => Str::lower($data['email']),
                'country' => Str::upper($data['country']),
            ]);

            if ($usernameChanged) {
                $user->username_changed_at = now();
            }

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            $profile = $user->profile()->firstOrCreate();
            $profile->fill([
                'headline' => $data['headline'] ?? null,
                'bio' => $data['bio'] ?? null,
                'links' => $data['links'] ?? null,
                'mentor_bio' => $data['mentor_bio'] ?? null,
            ])->save();

            return $profile;
        });
    }
}
