<?php

namespace App\Actions\Auth;

use App\Enums\Currency;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegisterUser
{
    /**
     * @param  array{name: string, username: string, email: string, password: string, preferred_currency?: string, country?: string|null}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'role' => Role::Learner,
                'preferred_currency' => Currency::from($data['preferred_currency'] ?? Currency::Ngn->value),
                'country' => isset($data['country']) && $data['country'] !== ''
                    ? Str::upper($data['country'])
                    : null,
            ]);

            $user->profile()->create();

            return $user;
        });
    }
}
