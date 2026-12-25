<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'hide_district')) {
                $table->boolean('hide_district')->default(false)->after('city_id');
            }
            if (!Schema::hasColumn('users', 'hide_age')) {
                $table->boolean('hide_age')->default(false)->after('age');
            }
            if (!Schema::hasColumn('users', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('is_local_blocked');
            }
        });

        $this->addIndexIfMissing('users', ['state', 'city'], 'idx_users_state_city');
        $this->addIndexIfMissing('users', ['playing_role'], 'idx_users_playing_role');
        $this->addIndexIfMissing('local_matches', ['status', 'starts_at'], 'idx_local_matches_status_starts');
        $this->addIndexIfMissing('local_matches', ['state', 'city'], 'idx_local_matches_state_city');
        $this->addIndexIfMissing('local_tournaments', ['status', 'start_date'], 'idx_local_tournaments_status_start');
        $this->addIndexIfMissing('local_tournaments', ['state', 'city'], 'idx_local_tournaments_state_city');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['hide_district', 'hide_age', 'is_verified'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }

    private function addIndexIfMissing(string $tableName, array $columns, string $indexName): void
    {
        try {
            $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();
            if (!in_array($indexName, $existing, true)) {
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->index($columns, $indexName);
                });
            }
        } catch (\Throwable $e) {
            // Skip if index already exists or column missing
        }
    }
};
