<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['users', 'local_teams', 'local_tournaments'];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'state_id')) {
                    $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
                }
                if (!Schema::hasColumn($tableName, 'city_id')) {
                    $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        $tables = ['users', 'local_teams', 'local_tournaments'];

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'city_id')) {
                    $table->dropConstrainedForeignId('city_id');
                }
                if (Schema::hasColumn($tableName, 'state_id')) {
                    $table->dropConstrainedForeignId('state_id');
                }
            });
        }
    }
};
