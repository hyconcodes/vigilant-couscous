<?php

namespace App\Actions\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RegisterUser
{
    /**
     * @param  array{name: string, username: string, email: string, password: string}  $data
     */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => Str::lower($data['username']),
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'password_set_at' => now(),
                'role' => Role::Learner,
            ]);

            $user->profile()->create([
                'terms_accepted_at' => now(),
                'terms_version' => config('legal.terms_version'),
            ]);

            return $user;
        });
    }
}
