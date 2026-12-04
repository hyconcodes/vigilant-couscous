<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->morphs('sellable');
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->timestamps();

            $table->unique(['sellable_type', 'sellable_id', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prices');
    }
};
