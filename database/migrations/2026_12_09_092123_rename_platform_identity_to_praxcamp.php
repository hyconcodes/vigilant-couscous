<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->setSetting('platform_name', 'Praxcamp');
        $this->setSetting('platform_tagline', 'Learn tech from zero.');
        $this->setSetting('contact_email', 'hello@praxcamp.app');

        DB::table('users')
            ->where('role', 'superadmin')
            ->where('username', 'owner')
            ->update(['email' => 'owner@praxcamp.app']);
    }

    public function down(): void
    {
        // Identity data is intentionally not reverted.
    }

    private function setSetting(string $key, string $value): void
    {
        $exists = DB::table('settings')->where('key', $key)->exists();

        if ($exists) {
            DB::table('settings')->where('key', $key)->update([
                'value' => json_encode($value),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('settings')->insert([
            'key' => $key,
            'value' => json_encode($value),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
