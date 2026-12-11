<?php

namespace Database\Seeders;

use App\Enums\Currency;
use App\Enums\Role;
use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(TopicSeeder::class);
        $this->call(PlanSeeder::class);
        $this->seedSettings();
        $this->seedSuperadmin();
    }

    private function seedSettings(): void
    {
        foreach (SettingKey::cases() as $key) {
            if (Setting::query()->whereKey($key->value)->doesntExist()) {
                Setting::set($key, $key->default());
            }
        }
    }

    private function seedSuperadmin(): void
    {
        $email = env('SUPERADMIN_EMAIL');
        $password = env('SUPERADMIN_PASSWORD');

        if (! $email || ! $password) {
            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => env('SUPERADMIN_NAME', 'Praxcamp Owner'),
                'username' => env('SUPERADMIN_USERNAME', 'owner'),
                'role' => Role::Superadmin,
                'preferred_currency' => Currency::Ngn,
                'country' => 'NG',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ],
        );
    }
}
