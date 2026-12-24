<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_challenges', function (Blueprint $table) {
            if (! Schema::hasColumn('team_challenges', 'is_late_cancellation')) {
                $table->boolean('is_late_cancellation')->default(false)->after('cancelled_at');
            }
        });

        Schema::table('local_matches', function (Blueprint $table) {
            if (! Schema::hasColumn('local_matches', 'is_late_cancellation')) {
                $table->boolean('is_late_cancellation')->default(false)->after('cancelled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('team_challenges', function (Blueprint $table) {
            if (Schema::hasColumn('team_challenges', 'is_late_cancellation')) {
                $table->dropColumn('is_late_cancellation');
            }
        });

        Schema::table('local_matches', function (Blueprint $table) {
            if (Schema::hasColumn('local_matches', 'is_late_cancellation')) {
                $table->dropColumn('is_late_cancellation');
            }
        });
    }
};
