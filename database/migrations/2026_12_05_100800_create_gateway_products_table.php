<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_products', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('bachs');
            $table->morphs('sellable');
            $table->string('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->string('product_id', 120);
            $table->timestamps();

            $table->unique(
                ['provider', 'sellable_type', 'sellable_id', 'currency', 'amount_minor'],
                'gateway_products_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_products');
    }
};
