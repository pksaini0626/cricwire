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
                if (!Schema::hasColumn('local_matches', 'round_number')) {
                    $table->unsignedSmallInteger('round_number')->nullable()->after('stage_type');
                }
                if (!Schema::hasColumn('local_matches', 'match_number')) {
                    $table->unsignedSmallInteger('match_number')->nullable()->after('round_number');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (Schema::hasColumn('local_matches', 'match_number')) {
                    $table->dropColumn('match_number');
                }
                if (Schema::hasColumn('local_matches', 'round_number')) {
                    $table->dropColumn('round_number');
                }
            });
        }
    }
};
