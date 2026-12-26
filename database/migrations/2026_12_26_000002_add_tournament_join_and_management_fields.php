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
                if (!Schema::hasColumn('local_tournaments', 'max_teams')) {
                    $table->unsignedInteger('max_teams')->nullable()->after('players_per_side');
                }
                if (!Schema::hasColumn('local_tournaments', 'join_mode')) {
                    $table->string('join_mode', 20)->default('public')->after('max_teams'); // public, invite_only, both
                }
                if (!Schema::hasColumn('local_tournaments', 'invite_token')) {
                    $table->string('invite_token', 64)->nullable()->unique('lt_invite_token_unique')->after('join_mode');
                }
                if (!Schema::hasColumn('local_tournaments', 'invite_revoked_at')) {
                    $table->timestamp('invite_revoked_at')->nullable()->after('invite_token');
                }
                if (!Schema::hasColumn('local_tournaments', 'organizer_contact_name')) {
                    $table->string('organizer_contact_name', 120)->nullable()->after('organizer_contact_number');
                }
                if (!Schema::hasColumn('local_tournaments', 'organizer_contact_visibility')) {
                    $table->string('organizer_contact_visibility', 20)->default('logged_in')->after('organizer_contact_name'); // everyone, logged_in, hidden
                }
                if (!Schema::hasColumn('local_tournaments', 'registration_closed_at')) {
                    $table->timestamp('registration_closed_at')->nullable()->after('entry_deadline');
                }
                if (!Schema::hasColumn('local_tournaments', 'cancellation_reason')) {
                    $table->text('cancellation_reason')->nullable()->after('status');
                }
                if (!Schema::hasColumn('local_tournaments', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable()->after('cancellation_reason');
                }
            });
        }

        if (Schema::hasTable('local_tournament_join_requests')) {
            Schema::table('local_tournament_join_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_join_requests', 'source')) {
                    $table->string('source', 30)->default('public')->after('status'); // public, invite_link, organiser_added
                }
                if (!Schema::hasColumn('local_tournament_join_requests', 'is_waitlist')) {
                    $table->boolean('is_waitlist')->default(false)->after('source');
                }
                if (!Schema::hasColumn('local_tournament_join_requests', 'attempt_number')) {
                    $table->unsignedTinyInteger('attempt_number')->default(1)->after('is_waitlist');
                }
                if (!Schema::hasColumn('local_tournament_join_requests', 'withdrawn_at')) {
                    $table->timestamp('withdrawn_at')->nullable()->after('reviewed_at');
                }
            });
        }

        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_teams', 'source')) {
                    $table->string('source', 30)->default('public')->after('coach_name');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'withdrawal_reason')) {
                    $table->text('withdrawal_reason')->nullable()->after('source');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'withdrawal_requested_at')) {
                    $table->timestamp('withdrawal_requested_at')->nullable()->after('withdrawal_reason');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'removed_reason')) {
                    $table->text('removed_reason')->nullable()->after('withdrawal_requested_at');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'removed_at')) {
                    $table->timestamp('removed_at')->nullable()->after('removed_reason');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_tournaments')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                foreach ([
                    'max_teams', 'join_mode', 'invite_token', 'invite_revoked_at',
                    'organizer_contact_name', 'organizer_contact_visibility',
                    'registration_closed_at', 'cancellation_reason', 'cancelled_at',
                ] as $col) {
                    if (Schema::hasColumn('local_tournaments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('local_tournament_join_requests')) {
            Schema::table('local_tournament_join_requests', function (Blueprint $table) {
                foreach (['source', 'is_waitlist', 'attempt_number', 'withdrawn_at'] as $col) {
                    if (Schema::hasColumn('local_tournament_join_requests', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                foreach (['source', 'withdrawal_reason', 'withdrawal_requested_at', 'removed_reason', 'removed_at'] as $col) {
                    if (Schema::hasColumn('local_tournament_teams', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
