<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('local_matches')) {
            return;
        }

        Schema::table('local_matches', function (Blueprint $table) {
            if (! Schema::hasColumn('local_matches', 'closure_pending_at')) {
                $table->timestamp('closure_pending_at')->nullable()->after('revised_target_runs');
            }
            if (! Schema::hasColumn('local_matches', 'share_points_snapshot')) {
                $table->boolean('share_points_snapshot')->nullable()->after('closure_pending_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('local_matches')) {
            return;
        }

        Schema::table('local_matches', function (Blueprint $table) {
            if (Schema::hasColumn('local_matches', 'closure_pending_at')) {
                $table->dropColumn('closure_pending_at');
            }
            if (Schema::hasColumn('local_matches', 'share_points_snapshot')) {
                $table->dropColumn('share_points_snapshot');
            }
        });
    }
};
