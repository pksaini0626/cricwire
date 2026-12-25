<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_teams', function (Blueprint $table) {
            if (! Schema::hasColumn('local_teams', 'admin_user_id')) {
                $table->foreignId('admin_user_id')
                    ->nullable()
                    ->after('created_by_user_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('local_teams', 'matches_played')) {
                $table->unsignedInteger('matches_played')->default(0)->after('coach_name');
            }
            if (! Schema::hasColumn('local_teams', 'matches_won')) {
                $table->unsignedInteger('matches_won')->default(0)->after('matches_played');
            }
            if (! Schema::hasColumn('local_teams', 'matches_lost')) {
                $table->unsignedInteger('matches_lost')->default(0)->after('matches_won');
            }
        });

        Schema::table('local_team_members', function (Blueprint $table) {
            if (! Schema::hasColumn('local_team_members', 'is_admin')) {
                $table->boolean('is_admin')->default(false)->after('role_in_team');
            }
        });

        // Backfill admin_user_id from existing creator columns
        DB::table('local_teams')
            ->whereNull('admin_user_id')
            ->update([
                'admin_user_id' => DB::raw('COALESCE(created_by_user_id, created_by)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('local_team_members', function (Blueprint $table) {
            if (Schema::hasColumn('local_team_members', 'is_admin')) {
                $table->dropColumn('is_admin');
            }
        });

        Schema::table('local_teams', function (Blueprint $table) {
            if (Schema::hasColumn('local_teams', 'admin_user_id')) {
                $table->dropConstrainedForeignId('admin_user_id');
            }
            foreach (['matches_played', 'matches_won', 'matches_lost'] as $col) {
                if (Schema::hasColumn('local_teams', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
