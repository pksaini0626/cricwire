<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (! Schema::hasColumn('local_balls', 'striker_member_id')) {
                    $table->foreignId('striker_member_id')->nullable()->after('ball_in_over')->constrained('local_team_members')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'non_striker_member_id')) {
                    $table->foreignId('non_striker_member_id')->nullable()->after('striker_member_id')->constrained('local_team_members')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'bowler_member_id')) {
                    $table->foreignId('bowler_member_id')->nullable()->after('non_striker_member_id')->constrained('local_team_members')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'dismissed_member_id')) {
                    $table->foreignId('dismissed_member_id')->nullable()->after('wicket_type')->constrained('local_team_members')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'fielder_member_id')) {
                    $table->foreignId('fielder_member_id')->nullable()->after('dismissed_member_id')->constrained('local_team_members')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'run_out_runs')) {
                    $table->unsignedTinyInteger('run_out_runs')->default(0)->after('fielder_member_id');
                }
            });
        }

        if (Schema::hasTable('local_innings') && ! Schema::hasColumn('local_innings', 'target_runs')) {
            Schema::table('local_innings', function (Blueprint $table) {
                $table->unsignedInteger('target_runs')->nullable()->after('legal_balls');
            });
        }

        if (Schema::hasTable('local_matches')) {
            DB::table('local_matches')
                ->where('status', 'upcoming')
                ->update(['status' => 'scheduled']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                foreach (['striker_member_id', 'non_striker_member_id', 'bowler_member_id', 'dismissed_member_id', 'fielder_member_id'] as $col) {
                    if (Schema::hasColumn('local_balls', $col)) {
                        $table->dropConstrainedForeignId($col);
                    }
                }
                if (Schema::hasColumn('local_balls', 'run_out_runs')) {
                    $table->dropColumn('run_out_runs');
                }
            });
        }

        if (Schema::hasTable('local_innings') && Schema::hasColumn('local_innings', 'target_runs')) {
            Schema::table('local_innings', function (Blueprint $table) {
                $table->dropColumn('target_runs');
            });
        }
    }
};
