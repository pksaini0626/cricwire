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
        Schema::table('local_tournaments', function (Blueprint $table) {
            //
            if (!Schema::hasColumn('local_tournaments', 'entry_deadline')) {
                $table->dateTime('entry_deadline')->nullable()->after('end_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('local_tournaments', function (Blueprint $table) {
            //
            if (Schema::hasColumn('local_tournaments', 'entry_deadline')) {
                $table->dropColumn('entry_deadline');
            }
        });
    }
};
