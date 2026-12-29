<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_teams')) {
            Schema::table('local_teams', function (Blueprint $table) {
                if (! Schema::hasColumn('local_teams', 'is_blocked')) {
                    $table->boolean('is_blocked')->default(false)->after('matches_lost');
                }
                if (! Schema::hasColumn('local_teams', 'blocked_reason')) {
                    $table->string('blocked_reason', 255)->nullable()->after('is_blocked');
                }
                if (! Schema::hasColumn('local_teams', 'blocked_at')) {
                    $table->timestamp('blocked_at')->nullable()->after('blocked_reason');
                }
                if (! Schema::hasColumn('local_teams', 'blocked_by')) {
                    $table->foreignId('blocked_by')
                        ->nullable()
                        ->after('blocked_at')
                        ->constrained('users')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_teams')) {
            Schema::table('local_teams', function (Blueprint $table) {
                if (Schema::hasColumn('local_teams', 'blocked_by')) {
                    $table->dropConstrainedForeignId('blocked_by');
                }
                if (Schema::hasColumn('local_teams', 'blocked_at')) {
                    $table->dropColumn('blocked_at');
                }
                if (Schema::hasColumn('local_teams', 'blocked_reason')) {
                    $table->dropColumn('blocked_reason');
                }
                if (Schema::hasColumn('local_teams', 'is_blocked')) {
                    $table->dropColumn('is_blocked');
                }
            });
        }
    }
};
