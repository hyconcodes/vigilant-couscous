<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('duration_unit', 10)->nullable()->change();
            $table->unsignedSmallInteger('duration_value')->nullable()->change();
            $table->unsignedInteger('price_ngn_minor')->nullable()->change();
            $table->unsignedInteger('price_usd_minor')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Legacy columns stay nullable; the old plan shape is retired.
    }
};
