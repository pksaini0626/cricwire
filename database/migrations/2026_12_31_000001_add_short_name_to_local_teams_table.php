<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('local_teams', 'short_name')) {
            Schema::table('local_teams', function (Blueprint $table) {
                $table->string('short_name', 4)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('local_teams', 'short_name')) {
            Schema::table('local_teams', function (Blueprint $table) {
                $table->dropColumn('short_name');
            });
        }
    }
};
