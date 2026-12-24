<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (! Schema::hasColumn('local_matches', 'captain_a_confirmed_at')) {
                $table->timestamp('captain_a_confirmed_at')->nullable()->after('result_text');
            }
            if (! Schema::hasColumn('local_matches', 'captain_b_confirmed_at')) {
                $table->timestamp('captain_b_confirmed_at')->nullable()->after('captain_a_confirmed_at');
            }
            if (! Schema::hasColumn('local_matches', 'disputed_by_user_id')) {
                $table->foreignId('disputed_by_user_id')
                    ->nullable()
                    ->after('captain_b_confirmed_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('local_matches', 'dispute_reason')) {
                $table->text('dispute_reason')->nullable()->after('disputed_by_user_id');
            }
            if (! Schema::hasColumn('local_matches', 'disputed_at')) {
                $table->timestamp('disputed_at')->nullable()->after('dispute_reason');
            }
            if (! Schema::hasColumn('local_matches', 'stats_applied_at')) {
                $table->timestamp('stats_applied_at')->nullable()->after('disputed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            if (Schema::hasColumn('local_matches', 'disputed_by_user_id')) {
                $table->dropConstrainedForeignId('disputed_by_user_id');
            }
            foreach ([
                'captain_a_confirmed_at',
                'captain_b_confirmed_at',
                'dispute_reason',
                'disputed_at',
                'stats_applied_at',
            ] as $column) {
                if (Schema::hasColumn('local_matches', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
