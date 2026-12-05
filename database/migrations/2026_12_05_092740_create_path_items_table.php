<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('path_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phase_id')->constrained('path_phases')->cascadeOnDelete();
            $table->morphs('itemable');
            $table->unsignedSmallInteger('position');
            $table->text('why')->nullable();
            $table->timestamps();

            $table->unique(['phase_id', 'itemable_type', 'itemable_id']);
            $table->index(['phase_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('path_items');
    }
};
