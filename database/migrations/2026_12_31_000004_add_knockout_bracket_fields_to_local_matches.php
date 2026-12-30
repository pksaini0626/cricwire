<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (!Schema::hasColumn('local_matches', 'bracket_label')) {
                $table->string('bracket_label', 20)->nullable()->after('match_number');
            }
            if (!Schema::hasColumn('local_matches', 'team_a_source_label')) {
                $table->string('team_a_source_label', 40)->nullable()->after('team_b_id');
            }
            if (!Schema::hasColumn('local_matches', 'team_b_source_label')) {
                $table->string('team_b_source_label', 40)->nullable()->after('team_a_source_label');
            }
            if (!Schema::hasColumn('local_matches', 'next_match_id')) {
                $table->unsignedBigInteger('next_match_id')->nullable()->after('match_number');
                $table->index('next_match_id', 'local_matches_next_match_id_idx');
            }
            if (!Schema::hasColumn('local_matches', 'next_match_slot')) {
                $table->string('next_match_slot', 1)->nullable()->after('next_match_id');
            }
        });

        // Knockout rows are created before both teams are known (TBD slots).
        foreach (['team_a_id', 'team_b_id'] as $column) {
            if (!Schema::hasColumn('local_matches', $column)) {
                continue;
            }
            $info = collect(Schema::getColumns('local_matches'))->firstWhere('name', $column);
            if ($info && empty($info['nullable'])) {
                Schema::table('local_matches', function (Blueprint $table) use ($column) {
                    $table->unsignedBigInteger($column)->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            foreach (['bracket_label', 'team_a_source_label', 'team_b_source_label', 'next_match_id', 'next_match_slot'] as $column) {
                if (Schema::hasColumn('local_matches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
