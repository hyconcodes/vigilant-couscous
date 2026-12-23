<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('builds')
            ->where('slug', 'all-html-tags-course')
            ->update(['access' => 'pass', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('builds')
            ->where('slug', 'all-html-tags-course')
            ->update(['access' => 'free', 'updated_at' => now()]);
    }
};
