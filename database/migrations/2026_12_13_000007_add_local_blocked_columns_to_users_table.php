<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'is_local_blocked')) {
                    $table->boolean('is_local_blocked')->default(false)->after('remember_token');
                }
                if (!Schema::hasColumn('users', 'local_blocked_reason')) {
                    $table->string('local_blocked_reason', 255)->nullable()->after('is_local_blocked');
                }
                if (!Schema::hasColumn('users', 'local_blocked_at')) {
                    $table->timestamp('local_blocked_at')->nullable()->after('local_blocked_reason');
                }
                if (!Schema::hasColumn('users', 'local_blocked_by')) {
                    $table->foreignId('local_blocked_by')->nullable()->after('local_blocked_at')->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'local_blocked_by')) {
                    $table->dropConstrainedForeignId('local_blocked_by');
                }
                if (Schema::hasColumn('users', 'local_blocked_at')) {
                    $table->dropColumn('local_blocked_at');
                }
                if (Schema::hasColumn('users', 'local_blocked_reason')) {
                    $table->dropColumn('local_blocked_reason');
                }
                if (Schema::hasColumn('users', 'is_local_blocked')) {
                    $table->dropColumn('is_local_blocked');
                }
            });
        }
    }
};
