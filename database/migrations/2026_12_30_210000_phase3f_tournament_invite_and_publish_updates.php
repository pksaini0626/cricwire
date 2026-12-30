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
                if (!Schema::hasColumn('local_tournaments', 'published_notified_at')) {
                    $table->timestamp('published_notified_at')->nullable()->after('registration_closed_at');
                }
            });
        }

        if (Schema::hasTable('local_tournament_team_invitations')) {
            Schema::table('local_tournament_team_invitations', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_team_invitations', 'entry_fee_snapshot')) {
                    $table->unsignedInteger('entry_fee_snapshot')->nullable()->after('message');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_tournaments') && Schema::hasColumn('local_tournaments', 'published_notified_at')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                $table->dropColumn('published_notified_at');
            });
        }

        if (Schema::hasTable('local_tournament_team_invitations') && Schema::hasColumn('local_tournament_team_invitations', 'entry_fee_snapshot')) {
            Schema::table('local_tournament_team_invitations', function (Blueprint $table) {
                $table->dropColumn('entry_fee_snapshot');
            });
        }
    }
};
