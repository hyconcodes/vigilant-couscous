<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('banned_at')->nullable()->after('role');
            $table->text('banned_reason')->nullable()->after('banned_at');
            $table->foreignId('banned_by')->nullable()->after('banned_reason')->constrained('users')->nullOnDelete();
        });

        foreach (['builds', 'courses', 'playlists', 'paths'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('review_note')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['builds', 'courses', 'playlists', 'paths'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('reviewed_by');
                $table->dropColumn(['review_note', 'submitted_at', 'reviewed_at']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('banned_by');
            $table->dropColumn(['banned_at', 'banned_reason']);
        });
    }
};
