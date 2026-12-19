<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'contact_email')
            ->where('value', json_encode('hello@praxcamp.app'))
            ->update([
                'value' => json_encode('hello@praxcamp.com'),
                'updated_at' => now(),
            ]);

        DB::table('users')
            ->where('email', 'owner@praxcamp.app')
            ->update(['email' => 'owner@praxcamp.com']);
    }

    public function down(): void
    {
        // Domain defaults are intentionally not reverted.
    }
};
