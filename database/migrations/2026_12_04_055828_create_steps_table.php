<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('build_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 160);
            $table->unsignedSmallInteger('est_minutes')->default(10);
            $table->boolean('is_free_preview')->default(false);
            $table->json('blocks')->nullable();
            $table->timestamps();

            $table->index(['build_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('steps');
    }
};
