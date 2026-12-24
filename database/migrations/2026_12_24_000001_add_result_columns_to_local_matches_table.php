<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (! Schema::hasColumn('local_matches', 'winner_team_id')) {
                $table->foreignId('winner_team_id')
                    ->nullable()
                    ->after('status')
                    ->constrained('local_teams')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('local_matches', 'margin_type')) {
                $table->string('margin_type', 20)->nullable()->after('winner_team_id');
            }
            if (! Schema::hasColumn('local_matches', 'margin_value')) {
                $table->unsignedInteger('margin_value')->nullable()->after('margin_type');
            }
            if (! Schema::hasColumn('local_matches', 'balls_remaining')) {
                $table->unsignedInteger('balls_remaining')->nullable()->after('margin_value');
            }
            if (! Schema::hasColumn('local_matches', 'result_text')) {
                $table->string('result_text', 255)->nullable()->after('balls_remaining');
            }
        });
    }

    public function down(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (Schema::hasColumn('local_matches', 'winner_team_id')) {
                $table->dropConstrainedForeignId('winner_team_id');
            }
            foreach (['margin_type', 'margin_value', 'balls_remaining', 'result_text'] as $column) {
                if (Schema::hasColumn('local_matches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
