<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('builds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('origin', 20)->default('mentor');
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->text('summary');
            $table->string('level', 20);
            $table->foreignId('topic_id')->constrained()->restrictOnDelete();
            $table->string('cover_path')->nullable();
            $table->string('access', 10)->default('free');
            $table->string('status', 20)->default('draft')->index();
            $table->string('visibility', 20)->default('public');
            $table->boolean('ai_assisted')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'published_at']);
            $table->index(['owner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('builds');
    }
};
