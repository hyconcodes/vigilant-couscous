<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_hours')->nullable()->after('plan_id');
        });

        Schema::table('passes', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_hours')->nullable()->after('plan_id');
        });

        foreach (DB::table('plans')->select('id', 'duration_hours')->get() as $plan) {
            if ($plan->duration_hours === null) {
                continue;
            }

            DB::table('orders')
                ->where('plan_id', $plan->id)
                ->whereNull('duration_hours')
                ->update(['duration_hours' => $plan->duration_hours]);

            DB::table('passes')
                ->where('plan_id', $plan->id)
                ->whereNull('duration_hours')
                ->update(['duration_hours' => $plan->duration_hours]);
        }

        DB::table('orders')->whereNull('duration_hours')->update(['duration_hours' => 24]);
        DB::table('passes')->whereNull('duration_hours')->update(['duration_hours' => 24]);

        $now = now();

        $day = DB::table('plans')->where('slug', 'day-pass')->first();
        $week = DB::table('plans')->where('slug', 'week-pass')->first();

        if ($day) {
            DB::table('plans')->where('id', $day->id)->update([
                'name' => 'Day Pass',
                'duration_hours' => 24,
                'updated_at' => $now,
            ]);

            DB::table('plan_prices')->updateOrInsert(
                ['plan_id' => $day->id, 'currency' => 'NGN'],
                ['amount_minor' => 150000, 'updated_at' => $now, 'created_at' => $now],
            );
        }

        if ($week) {
            DB::table('plans')->where('id', $week->id)->update([
                'name' => 'Week Pass',
                'duration_hours' => 168,
                'updated_at' => $now,
            ]);

            DB::table('plan_prices')->updateOrInsert(
                ['plan_id' => $week->id, 'currency' => 'NGN'],
                ['amount_minor' => 1050000, 'updated_at' => $now, 'created_at' => $now],
            );
        }

        $dayAmount = $day
            ? (int) DB::table('plan_prices')->where('plan_id', $day->id)->where('currency', 'NGN')->value('amount_minor')
            : 150000;

        $flex = DB::table('plans')->where('slug', 'flex-pass')->first();

        if ($flex) {
            DB::table('plans')->where('id', $flex->id)->update([
                'name' => 'Flex Pass',
                'description' => 'Choose your own hours in 24-hour blocks. Learn at the pace that fits your week.',
                'duration_hours' => 24,
                'is_active' => true,
                'is_highlighted' => false,
                'sort_order' => 3,
                'updated_at' => $now,
            ]);

            $flexId = $flex->id;
        } else {
            $flexId = DB::table('plans')->insertGetId([
                'name' => 'Flex Pass',
                'slug' => 'flex-pass',
                'description' => 'Choose your own hours in 24-hour blocks. Learn at the pace that fits your week.',
                'duration_hours' => 24,
                'is_active' => true,
                'is_highlighted' => false,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('plan_prices')->updateOrInsert(
            ['plan_id' => $flexId, 'currency' => 'NGN'],
            ['amount_minor' => $dayAmount, 'updated_at' => $now, 'created_at' => $now],
        );
    }

    public function down(): void
    {
        $flex = DB::table('plans')->where('slug', 'flex-pass')->first();

        if ($flex && ! DB::table('passes')->where('plan_id', $flex->id)->exists()) {
            DB::table('plan_prices')->where('plan_id', $flex->id)->delete();
            DB::table('plans')->where('id', $flex->id)->delete();
        }

        Schema::table('passes', function (Blueprint $table) {
            $table->dropColumn('duration_hours');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('duration_hours');
        });
    }
};
