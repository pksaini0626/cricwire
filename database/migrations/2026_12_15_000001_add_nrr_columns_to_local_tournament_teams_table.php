<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_teams', 'matches_played')) {
                    $table->unsignedInteger('matches_played')->default(0)->after('coach_name');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'wins')) {
                    $table->unsignedInteger('wins')->default(0)->after('matches_played');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'losses')) {
                    $table->unsignedInteger('losses')->default(0)->after('wins');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'ties')) {
                    $table->unsignedInteger('ties')->default(0)->after('losses');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'no_results')) {
                    $table->unsignedInteger('no_results')->default(0)->after('ties');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'points')) {
                    $table->unsignedInteger('points')->default(0)->after('no_results');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'total_runs_scored')) {
                    $table->unsignedInteger('total_runs_scored')->default(0)->after('points');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'total_balls_faced')) {
                    $table->unsignedInteger('total_balls_faced')->default(0)->after('total_runs_scored');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'total_runs_conceded')) {
                    $table->unsignedInteger('total_runs_conceded')->default(0)->after('total_balls_faced');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'total_balls_bowled')) {
                    $table->unsignedInteger('total_balls_bowled')->default(0)->after('total_runs_conceded');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'net_run_rate')) {
                    $table->decimal('net_run_rate', 8, 3)->default(0.000)->after('total_balls_bowled');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                $columns = [
                    'matches_played',
                    'wins',
                    'losses',
                    'ties',
                    'no_results',
                    'points',
                    'total_runs_scored',
                    'total_balls_faced',
                    'total_runs_conceded',
                    'total_balls_bowled',
                    'net_run_rate',
                ];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('local_tournament_teams', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
