<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (!Schema::hasColumn('local_matches', 'source_type')) {
                $table->string('source_type', 20)->nullable()->after('id');
            }
            if (!Schema::hasColumn('local_matches', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
            if (!Schema::hasColumn('local_matches', 'creator_id')) {
                $table->foreignId('creator_id')->nullable()->after('organizer_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'public_id')) {
                $table->unsignedInteger('public_id')->nullable()->after('source_id');
            }
            if (!Schema::hasColumn('local_matches', 'slug')) {
                $table->string('slug', 160)->nullable()->after('public_id');
            }
            if (!Schema::hasColumn('local_matches', 'state')) {
                $table->string('state', 100)->nullable()->after('ground_city');
            }
            if (!Schema::hasColumn('local_matches', 'city')) {
                $table->string('city', 100)->nullable()->after('state');
            }
            if (!Schema::hasColumn('local_matches', 'starts_at')) {
                $table->timestamp('starts_at')->nullable()->after('scheduled_at');
            }
            if (!Schema::hasColumn('local_matches', 'ground_address')) {
                $table->text('ground_address')->nullable()->after('ground_name');
            }
            if (!Schema::hasColumn('local_matches', 'pitch_type')) {
                $table->string('pitch_type', 60)->nullable()->after('ground_address');
            }
            if (!Schema::hasColumn('local_matches', 'ball_type')) {
                $table->string('ball_type', 60)->nullable()->after('pitch_type');
            }
            if (!Schema::hasColumn('local_matches', 'toss_status')) {
                $table->string('toss_status', 20)->default('pending')->after('status');
            }
            if (!Schema::hasColumn('local_matches', 'toss_winner_team_id')) {
                $table->foreignId('toss_winner_team_id')->nullable()->after('toss_status')->constrained('local_teams')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'toss_decision')) {
                $table->string('toss_decision', 10)->nullable()->after('toss_winner_team_id');
            }
            if (!Schema::hasColumn('local_matches', 'umpire_1')) {
                $table->string('umpire_1', 120)->nullable()->after('toss_decision');
            }
            if (!Schema::hasColumn('local_matches', 'umpire_2')) {
                $table->string('umpire_2', 120)->nullable()->after('umpire_1');
            }
            if (!Schema::hasColumn('local_matches', 'reserve_umpire')) {
                $table->string('reserve_umpire', 120)->nullable()->after('umpire_2');
            }
            if (!Schema::hasColumn('local_matches', 'scorer_id')) {
                $table->foreignId('scorer_id')->nullable()->after('reserve_umpire')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'man_of_the_match_player_id')) {
                $table->foreignId('man_of_the_match_player_id')->nullable()->after('man_of_match_user_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'sponsor_name')) {
                $table->string('sponsor_name', 120)->nullable()->after('man_of_the_match_player_id');
            }
            if (!Schema::hasColumn('local_matches', 'sponsor_logo')) {
                $table->string('sponsor_logo', 255)->nullable()->after('sponsor_name');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_url')) {
                $table->string('streaming_url', 500)->nullable()->after('sponsor_logo');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_video_id')) {
                $table->string('streaming_video_id', 32)->nullable()->after('streaming_url');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_channel_name')) {
                $table->string('streaming_channel_name', 120)->nullable()->after('streaming_video_id');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_added_by_user_id')) {
                $table->foreignId('streaming_added_by_user_id')->nullable()->after('streaming_channel_name')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'streaming_updated_at')) {
                $table->timestamp('streaming_updated_at')->nullable()->after('streaming_added_by_user_id');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_consent')) {
                $table->boolean('streaming_consent')->default(false)->after('streaming_updated_at');
            }
            if (!Schema::hasColumn('local_matches', 'streaming_consent_at')) {
                $table->timestamp('streaming_consent_at')->nullable()->after('streaming_consent');
            }
            if (!Schema::hasColumn('local_matches', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('streaming_consent_at');
            }
            if (!Schema::hasColumn('local_matches', 'cancelled_by_user_id')) {
                $table->foreignId('cancelled_by_user_id')->nullable()->after('cancellation_reason')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_matches', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancelled_by_user_id');
            }

            $table->unique('public_id', 'local_matches_public_id_unique');
            $table->unique(['source_type', 'source_id'], 'local_matches_source_unique');
        });
    }

    public function down(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            $table->dropUnique('local_matches_public_id_unique');
            $table->dropUnique('local_matches_source_unique');
        });
    }
};
