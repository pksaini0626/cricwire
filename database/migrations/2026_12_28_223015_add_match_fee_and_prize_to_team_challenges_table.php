<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('team_challenges', function (Blueprint $table) {
            if (!Schema::hasColumn('team_challenges', 'match_fee')) {
                $table->string('match_fee', 100)->nullable()->after('rules_note');
            }
            if (!Schema::hasColumn('team_challenges', 'prize')) {
                $table->string('prize', 150)->nullable()->after('match_fee');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('team_challenges', function (Blueprint $table) {
            $cols = array_filter(['match_fee', 'prize'], fn ($col) => Schema::hasColumn('team_challenges', $col));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
