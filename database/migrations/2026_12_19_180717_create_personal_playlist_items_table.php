<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_playlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('personal_playlist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('build_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['personal_playlist_id', 'build_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_playlist_items');
    }
};
