<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('local_tournaments', 'qualifiers_per_group')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                $table->unsignedInteger('qualifiers_per_group')->nullable()->after('tiebreaker_order');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('local_tournaments', 'qualifiers_per_group')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                $table->dropColumn('qualifiers_per_group');
            });
        }
    }
};
