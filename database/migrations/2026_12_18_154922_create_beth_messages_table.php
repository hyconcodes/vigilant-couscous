<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('beth_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beth_conversation_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->text('content');
            $table->text('prompt')->nullable();
            $table->string('action', 30)->nullable();
            $table->text('selection')->nullable();
            $table->foreignId('ai_generation_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['beth_conversation_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beth_messages');
    }
};
