<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->string('duration_unit', 10);
            $table->unsignedSmallInteger('duration_value');
            $table->unsignedInteger('price_ngn_minor');
            $table->unsignedInteger('price_usd_minor')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        $plans = [
            ['Daily', 'daily', 'day', 1, 200000, 200, 1],
            ['Weekly', 'weekly', 'week', 1, 800000, 600, 2],
            ['Monthly', 'monthly', 'month', 1, 2500000, 1500, 3],
            ['2 Months', '2-months', 'month', 2, 4500000, 2800, 4],
            ['3 Months', '3-months', 'month', 3, 6000000, 3900, 5],
            ['6 Months', '6-months', 'month', 6, 11000000, 6900, 6],
            ['8 Months', '8-months', 'month', 8, 14000000, 8900, 7],
            ['12 Months', '12-months', 'month', 12, 18000000, 12000, 8],
        ];

        foreach ($plans as [$name, $slug, $unit, $value, $ngn, $usd, $sort]) {
            DB::table('plans')->insert([
                'name' => $name,
                'slug' => $slug,
                'description' => 'Full access to every Praxcamp Build, Course, Playlist and Path.',
                'duration_unit' => $unit,
                'duration_value' => $value,
                'price_ngn_minor' => $ngn,
                'price_usd_minor' => $usd,
                'is_active' => true,
                'sort_order' => $sort,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
