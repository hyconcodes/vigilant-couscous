<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_minor')->nullable()->after('total_minor');
        });

        DB::table('orders')->whereNull('amount_minor')->update([
            'amount_minor' => DB::raw('total_minor'),
        ]);

        Schema::table('plan_prices', function (Blueprint $table) {
            $table->string('gateway_product_id', 120)->nullable()->unique()->after('amount_minor');
        });

        Schema::create('passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('source', 20)->default('purchase');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'ends_at']);
            $table->index(['user_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passes');

        Schema::table('plan_prices', function (Blueprint $table) {
            $table->dropUnique(['gateway_product_id']);
            $table->dropColumn('gateway_product_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('amount_minor');
        });
    }
};
