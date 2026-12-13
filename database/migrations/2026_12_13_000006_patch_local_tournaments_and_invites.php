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
                if (!Schema::hasColumn('local_tournaments', 'state')) {
                    $table->string('state', 100)->nullable()->after('pitch_type');
                }
                if (!Schema::hasColumn('local_tournaments', 'city')) {
                    $table->string('city', 100)->nullable()->after('state');
                }
                if (!Schema::hasColumn('local_tournaments', 'ground_name')) {
                    $table->string('ground_name', 150)->nullable()->after('city');
                }
            });
        }

        if (!Schema::hasTable('local_team_invites')) {
            Schema::create('local_team_invites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->string('team_slot_name', 150);
                $table->string('invite_token', 64)->unique();
                $table->foreignId('invited_creator_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 20)->default('pending'); // pending, accepted, submitted, approved, rejected
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->text('rejection_reason')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_teams', 'status')) {
                    $table->string('status', 20)->default('draft')->after('coach_name'); // draft, submitted, approved, rejected
                }
                if (!Schema::hasColumn('local_tournament_teams', 'submitted_by')) {
                    $table->foreignId('submitted_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_tournament_teams', 'rejection_reason')) {
                    $table->text('rejection_reason')->nullable()->after('submitted_by');
                }
            });
        }

        if (!Schema::hasTable('local_match_edits')) {
            Schema::create('local_match_edits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->foreignId('edited_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->text('edit_note')->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('local_matches', 'last_edited_by_user_id')) {
                    $table->foreignId('last_edited_by_user_id')->nullable()->after('man_of_match_user_id')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'last_edited_at')) {
                    $table->timestamp('last_edited_at')->nullable()->after('last_edited_by_user_id');
                }
                if (!Schema::hasColumn('local_matches', 'is_edit_unlocked')) {
                    $table->boolean('is_edit_unlocked')->default(false)->after('last_edited_at');
                }
                if (!Schema::hasColumn('local_matches', 'unlock_reason')) {
                    $table->text('unlock_reason')->nullable()->after('is_edit_unlocked');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_edits');
        Schema::dropIfExists('local_team_invites');
    }
};
