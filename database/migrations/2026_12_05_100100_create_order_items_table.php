<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->morphs('sellable');
            $table->foreignId('publisher_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('unit_price_minor');
            $table->unsignedSmallInteger('commission_bps');
            $table->unsignedBigInteger('commission_minor');
            $table->unsignedBigInteger('publisher_earning_minor');
            $table->timestamps();

            $table->unique(['order_id', 'sellable_type', 'sellable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
