<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_tournaments')) {
            Schema::create('local_tournaments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
                $table->string('name', 150);
                $table->string('slug', 180)->unique();
                $table->string('category', 30);
                $table->string('ball_type', 30);
                $table->string('match_type', 30);
                $table->string('pitch_type', 30);
                $table->string('ground_name', 150)->nullable();
                $table->string('ground_city', 100)->nullable();
                $table->text('ground_address')->nullable();
                $table->longText('tournament_rules')->nullable();
                $table->json('organizer_names')->nullable();
                $table->json('umpires')->nullable();
                $table->json('prizes')->nullable();
                $table->string('banner_path', 255)->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->string('status', 20)->default('upcoming');
                $table->integer('max_overs')->nullable();
                $table->integer('max_balls')->nullable();
                $table->integer('pairs_count')->nullable();
                $table->integer('overs_per_pair')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('local_tournament_teams')) {
            Schema::create('local_tournament_teams', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('captain_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('vice_captain_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('coach_name', 150)->nullable();
                $table->timestamps();

                $table->unique(['local_tournament_id', 'local_team_id'], 'local_tournament_teams_unique');
            });
        }

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('local_matches', 'tournament_id')) {
                    $table->foreignId('tournament_id')->nullable()->after('organizer_id')->constrained('local_tournaments')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_a_id')) {
                    $table->foreignId('team_a_id')->nullable()->after('tournament_id')->constrained('local_teams')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_b_id')) {
                    $table->foreignId('team_b_id')->nullable()->after('team_a_id')->constrained('local_teams')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_a_captain_id')) {
                    $table->foreignId('team_a_captain_id')->nullable()->after('team_b_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_a_vice_captain_id')) {
                    $table->foreignId('team_a_vice_captain_id')->nullable()->after('team_a_captain_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_b_captain_id')) {
                    $table->foreignId('team_b_captain_id')->nullable()->after('team_a_vice_captain_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'team_b_vice_captain_id')) {
                    $table->foreignId('team_b_vice_captain_id')->nullable()->after('team_b_captain_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'ground_name')) {
                    $table->string('ground_name', 150)->nullable()->after('team_b_vice_captain_id');
                }
                if (!Schema::hasColumn('local_matches', 'ground_city')) {
                    $table->string('ground_city', 100)->nullable()->after('ground_name');
                }
                if (!Schema::hasColumn('local_matches', 'max_overs')) {
                    $table->integer('max_overs')->nullable()->after('overs');
                }
                if (!Schema::hasColumn('local_matches', 'max_balls')) {
                    $table->integer('max_balls')->nullable()->after('max_overs');
                }
                if (!Schema::hasColumn('local_matches', 'pairs_count')) {
                    $table->integer('pairs_count')->nullable()->after('max_balls');
                }
                if (!Schema::hasColumn('local_matches', 'overs_per_pair')) {
                    $table->integer('overs_per_pair')->nullable()->after('pairs_count');
                }
                if (!Schema::hasColumn('local_matches', 'scheduled_at')) {
                    $table->timestamp('scheduled_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('local_matches', 'man_of_match_user_id')) {
                    $table->foreignId('man_of_match_user_id')->nullable()->after('ended_at')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (!Schema::hasTable('local_tournament_awards')) {
            Schema::create('local_tournament_awards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('man_of_series_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_tournament_awards');
        Schema::dropIfExists('local_tournament_teams');
        Schema::dropIfExists('local_tournaments');
    }
};
