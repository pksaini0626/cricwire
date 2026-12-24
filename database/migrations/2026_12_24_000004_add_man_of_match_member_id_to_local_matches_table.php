<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_matches') && ! Schema::hasColumn('local_matches', 'man_of_match_member_id')) {
            Schema::table('local_matches', function (Blueprint $table) {
                $table->foreignId('man_of_match_member_id')
                    ->nullable()
                    ->after('man_of_the_match_player_id')
                    ->constrained('local_team_members')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_matches') && Schema::hasColumn('local_matches', 'man_of_match_member_id')) {
            Schema::table('local_matches', function (Blueprint $table) {
                $table->dropConstrainedForeignId('man_of_match_member_id');
            });
        }
    }
};
