<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_metric_samples', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('captured_at')->index();
            $table->string('source', 16)->default('mcp');
            $table->decimal('cpu_percent', 5, 2)->nullable();
            $table->unsignedInteger('mem_used_mb')->nullable();
            $table->unsignedInteger('mem_limit_mb')->nullable();
            $table->unsignedInteger('io_kbps')->nullable();
            $table->unsignedInteger('iops')->nullable();
            $table->unsignedInteger('processes')->nullable();
            $table->unsignedInteger('entry_processes')->nullable();
            $table->unsignedInteger('disk_used_mb')->nullable();
            $table->unsignedInteger('inodes_used')->nullable();
            $table->unsignedInteger('ttfb_ms')->nullable();
            $table->unsignedInteger('ssl_days_left')->nullable();
            $table->timestamps();

            $table->index(['captured_at', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('server_metric_samples');
    }
};
