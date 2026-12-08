<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showcases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('build_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 180)->unique();
            $table->string('title', 160);
            $table->text('summary_final')->nullable();
            $table->text('summary_ai')->nullable();
            $table->json('skills')->nullable();
            $table->longText('challenges')->nullable();
            $table->json('evidence_links')->nullable();
            $table->json('screenshots')->nullable();
            $table->string('visibility', 20)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedBigInteger('ai_generation_id')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'build_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcases');
    }
};
