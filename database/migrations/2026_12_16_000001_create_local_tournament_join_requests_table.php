<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_tournament_join_requests')) {
            Schema::create('local_tournament_join_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('captain_contact_number', 30);
                $table->json('selected_player_ids');
                $table->string('status', 20)->default('pending');
                $table->text('rejection_reason')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->unique(['local_tournament_id', 'local_team_id'], 'ltjr_tournament_team_unique');
            });
        }

        if (Schema::hasTable('local_tournament_teams') && !Schema::hasColumn('local_tournament_teams', 'selected_player_ids')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                $table->json('selected_player_ids')->nullable()->after('coach_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_tournament_teams') && Schema::hasColumn('local_tournament_teams', 'selected_player_ids')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                $table->dropColumn('selected_player_ids');
            });
        }

        Schema::dropIfExists('local_tournament_join_requests');
    }
};
