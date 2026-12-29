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
                if (!Schema::hasColumn('local_matches', 'reporting_at')) {
                    $table->timestamp('reporting_at')->nullable()->after('scheduled_at');
                }
                if (!Schema::hasColumn('local_matches', 'actual_start_at')) {
                    $table->timestamp('actual_start_at')->nullable()->after('reporting_at');
                }
                if (!Schema::hasColumn('local_matches', 'delay_reason')) {
                    $table->string('delay_reason', 40)->nullable()->after('actual_start_at');
                }
                if (!Schema::hasColumn('local_matches', 'delay_note')) {
                    $table->text('delay_note')->nullable()->after('delay_reason');
                }
                if (!Schema::hasColumn('local_matches', 'expected_next_update_at')) {
                    $table->timestamp('expected_next_update_at')->nullable()->after('delay_note');
                }
                if (!Schema::hasColumn('local_matches', 'last_status_updated_by_user_id')) {
                    $table->foreignId('last_status_updated_by_user_id')->nullable()->after('expected_next_update_at')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'last_status_updated_at')) {
                    $table->timestamp('last_status_updated_at')->nullable()->after('last_status_updated_by_user_id');
                }
                if (!Schema::hasColumn('local_matches', 'abandon_reason')) {
                    $table->text('abandon_reason')->nullable()->after('last_status_updated_at');
                }
                if (!Schema::hasColumn('local_matches', 'no_result_reason')) {
                    $table->text('no_result_reason')->nullable()->after('abandon_reason');
                }
                if (!Schema::hasColumn('local_matches', 'abandoned_at')) {
                    $table->timestamp('abandoned_at')->nullable()->after('no_result_reason');
                }
                if (!Schema::hasColumn('local_matches', 'walkover_reason')) {
                    $table->text('walkover_reason')->nullable()->after('abandoned_at');
                }
                if (!Schema::hasColumn('local_matches', 'walkover_present_team_id')) {
                    $table->unsignedBigInteger('walkover_present_team_id')->nullable()->after('walkover_reason');
                }
                if (!Schema::hasColumn('local_matches', 'reschedule_count')) {
                    $table->unsignedInteger('reschedule_count')->default(0)->after('walkover_present_team_id');
                }
                if (!Schema::hasColumn('local_matches', 'revised_target_runs')) {
                    $table->unsignedInteger('revised_target_runs')->nullable()->after('reschedule_count');
                }
            });
        }

        if (!Schema::hasTable('local_match_status_histories')) {
            Schema::create('local_match_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30)->nullable();
                $table->string('action', 40);
                $table->text('reason')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('old_scheduled_at')->nullable();
                $table->timestamp('new_scheduled_at')->nullable();
                $table->json('metadata')->nullable();
                $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['local_match_id', 'created_at'], 'lmsh_match_created_index');
            });
        }

        if (Schema::hasTable('local_tournaments')
            && !Schema::hasColumn('local_tournaments', 'share_abandoned_no_result_points')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                $table->boolean('share_abandoned_no_result_points')->default(true)->after('points_config');
            });
        }

        if (Schema::hasTable('local_match_change_requests')
            && !Schema::hasColumn('local_match_change_requests', 'proposed_present_team_id')) {
            Schema::table('local_match_change_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('proposed_present_team_id')->nullable()->after('proposed_time');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_status_histories');

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (Schema::hasColumn('local_matches', 'last_status_updated_by_user_id')) {
                    $table->dropConstrainedForeignId('last_status_updated_by_user_id');
                }
                foreach ([
                    'reporting_at', 'actual_start_at', 'delay_reason', 'delay_note',
                    'expected_next_update_at', 'last_status_updated_at', 'abandon_reason',
                    'no_result_reason', 'abandoned_at', 'walkover_reason',
                    'walkover_present_team_id', 'reschedule_count', 'revised_target_runs',
                ] as $col) {
                    if (Schema::hasColumn('local_matches', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('local_tournaments') && Schema::hasColumn('local_tournaments', 'share_abandoned_no_result_points')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                $table->dropColumn('share_abandoned_no_result_points');
            });
        }

        if (Schema::hasTable('local_match_change_requests') && Schema::hasColumn('local_match_change_requests', 'proposed_present_team_id')) {
            Schema::table('local_match_change_requests', function (Blueprint $table) {
                $table->dropColumn('proposed_present_team_id');
            });
        }
    }
};
