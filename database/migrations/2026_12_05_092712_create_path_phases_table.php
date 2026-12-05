<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('path_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('path_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['path_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('path_phases');
    }
};
