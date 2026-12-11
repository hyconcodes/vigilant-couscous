<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_hours')->nullable()->after('description');
            $table->boolean('is_highlighted')->default(false)->after('is_active');
        });

        Schema::create('plan_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 3);
            $table->unsignedInteger('amount_minor');
            $table->timestamps();

            $table->unique(['plan_id', 'currency']);
        });

        $day = DB::table('plans')->where('slug', 'daily')->first();
        $week = DB::table('plans')->where('slug', 'weekly')->first();

        if ($day) {
            DB::table('plans')->where('id', $day->id)->update([
                'name' => 'Day Pass',
                'slug' => 'day-pass',
                'description' => '24 hours of full access. Learn anything, at any hour that suits you.',
                'duration_hours' => 24,
                'is_active' => true,
                'is_highlighted' => false,
                'updated_at' => now(),
            ]);
        }

        if ($week) {
            DB::table('plans')->where('id', $week->id)->update([
                'name' => 'Week Pass',
                'slug' => 'week-pass',
                'description' => '7 days of full access. Build the habit and finish a Build.',
                'duration_hours' => 168,
                'is_active' => true,
                'is_highlighted' => true,
                'updated_at' => now(),
            ]);
        }

        if ($day) {
            DB::table('plan_prices')->updateOrInsert(
                ['plan_id' => $day->id, 'currency' => 'NGN'],
                ['amount_minor' => 200000, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        if ($week) {
            DB::table('plan_prices')->updateOrInsert(
                ['plan_id' => $week->id, 'currency' => 'NGN'],
                ['amount_minor' => 1200000, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        DB::table('plans')
            ->whereNotIn('slug', ['day-pass', 'week-pass'])
            ->update(['is_active' => false, 'is_highlighted' => false, 'updated_at' => now()]);

        foreach (['builds', 'courses', 'playlists', 'paths'] as $tableName) {
            DB::table($tableName)->where('access', 'paid')->update(['access' => 'pass']);
        }
    }

    public function down(): void
    {
        foreach (['builds', 'courses', 'playlists', 'paths'] as $tableName) {
            DB::table($tableName)->where('access', 'pass')->update(['access' => 'paid']);
        }

        Schema::dropIfExists('plan_prices');

        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['duration_hours', 'is_highlighted']);
        });
    }
};
