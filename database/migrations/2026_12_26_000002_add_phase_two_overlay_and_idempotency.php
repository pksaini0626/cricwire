<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('local_matches', 'overlay_token')) {
                    $table->string('overlay_token', 64)->nullable()->unique()->after('scorer_invite_pin');
                }
                if (!Schema::hasColumn('local_matches', 'overlay_token_rotated_at')) {
                    $table->timestamp('overlay_token_rotated_at')->nullable()->after('overlay_token');
                }
                if (!Schema::hasColumn('local_matches', 'overlay_version')) {
                    $table->unsignedInteger('overlay_version')->default(1)->after('overlay_token_rotated_at');
                }
            });
        }

        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (!Schema::hasColumn('local_balls', 'idempotency_key')) {
                    $table->string('idempotency_key', 100)->nullable()->unique()->after('ball_number');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_balls') && Schema::hasColumn('local_balls', 'idempotency_key')) {
            Schema::table('local_balls', function (Blueprint $table) {
                $table->dropUnique(['idempotency_key']);
                $table->dropColumn('idempotency_key');
            });
        }

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (Schema::hasColumn('local_matches', 'overlay_token')) {
                    $table->dropUnique(['overlay_token']);
                    $table->dropColumn('overlay_token');
                }
                if (Schema::hasColumn('local_matches', 'overlay_token_rotated_at')) {
                    $table->dropColumn('overlay_token_rotated_at');
                }
                if (Schema::hasColumn('local_matches', 'overlay_version')) {
                    $table->dropColumn('overlay_version');
                }
            });
        }
    }
};
