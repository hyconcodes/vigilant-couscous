<?php

use App\Enums\SettingKey;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $current = DB::table('settings')->where('key', 'platform_tagline')->value('value');

        if ($current !== json_encode('Learn tech from zero.')) {
            return;
        }

        Setting::set(SettingKey::PlatformTagline, 'Start from zero. Learn by building');
    }

    public function down(): void
    {
        // The tagline is intentionally not reverted.
    }
};
