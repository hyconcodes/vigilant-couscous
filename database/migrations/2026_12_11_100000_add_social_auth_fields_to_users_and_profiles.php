<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
            $table->timestamp('password_set_at')->nullable()->after('password');
            $table->timestamp('password_setup_sent_at')->nullable()->after('password_set_at');
            $table->timestamp('username_changed_at')->nullable()->after('username');
        });

        DB::table('users')
            ->whereNotNull('password')
            ->whereNull('password_set_at')
            ->update([
                'password_set_at' => DB::raw('updated_at'),
            ]);

        Schema::table('profiles', function (Blueprint $table) {
            $table->timestamp('terms_accepted_at')->nullable()->after('mentor_bio');
            $table->string('terms_version', 20)->nullable()->after('terms_accepted_at');
            $table->string('avatar_source', 20)->nullable()->after('avatar_path');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'terms_version', 'avatar_source']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['password_set_at', 'password_setup_sent_at', 'username_changed_at']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
