<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_tournaments')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournaments', 'organizer_contact_number')) {
                    $table->string('organizer_contact_number', 30)->nullable()->after('organizer_names');
                }
                if (!Schema::hasColumn('local_tournaments', 'organizer_cricwire_id')) {
                    $table->string('organizer_cricwire_id', 60)->nullable()->after('organizer_contact_number');
                }
                if (!Schema::hasColumn('local_tournaments', 'match_timing')) {
                    $table->string('match_timing', 50)->nullable()->after('end_date');
                }
                if (!Schema::hasColumn('local_tournaments', 'players_per_side')) {
                    $table->unsignedTinyInteger('players_per_side')->default(11)->after('max_overs');
                }
            });
        }

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('local_matches', 'organizer_contact_number')) {
                    $table->string('organizer_contact_number', 30)->nullable()->after('ground_city');
                }
                if (!Schema::hasColumn('local_matches', 'organizer_cricwire_id')) {
                    $table->string('organizer_cricwire_id', 60)->nullable()->after('organizer_contact_number');
                }
                if (!Schema::hasColumn('local_matches', 'match_timing')) {
                    $table->string('match_timing', 50)->nullable()->after('scheduled_at');
                }
                if (!Schema::hasColumn('local_matches', 'players_per_side')) {
                    $table->unsignedTinyInteger('players_per_side')->default(11)->after('max_overs');
                }
                if (!Schema::hasColumn('local_matches', 'match_rules')) {
                    $table->longText('match_rules')->nullable()->after('players_per_side');
                }
                if (!Schema::hasColumn('local_matches', 'prizes')) {
                    $table->json('prizes')->nullable()->after('match_rules');
                }
                if (!Schema::hasColumn('local_matches', 'prize_winners')) {
                    $table->json('prize_winners')->nullable()->after('man_of_match_user_id');
                }
            });
        }

        if (Schema::hasTable('local_tournament_awards')) {
            Schema::table('local_tournament_awards', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_awards', 'winning_team_id')) {
                    $table->foreignId('winning_team_id')->nullable()->after('man_of_series_user_id')->constrained('local_teams')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_tournament_awards', 'best_batsman_user_id')) {
                    $table->foreignId('best_batsman_user_id')->nullable()->after('winning_team_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_tournament_awards', 'best_bowler_user_id')) {
                    $table->foreignId('best_bowler_user_id')->nullable()->after('best_batsman_user_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_tournament_awards', 'prize_winners')) {
                    $table->json('prize_winners')->nullable()->after('best_bowler_user_id');
                }
            });
        }
    }

    public function down(): void
    {
        // Non-destructive down
    }
};
