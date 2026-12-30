<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_matches') && ! Schema::hasColumn('local_matches', 'scorer_pin_expires_at')) {
            Schema::table('local_matches', function (Blueprint $table) {
                $table->timestamp('scorer_pin_expires_at')->nullable()->after('scorer_invite_pin');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('local_matches', 'scorer_pin_expires_at')) {
            Schema::table('local_matches', function (Blueprint $table) {
                $table->dropColumn('scorer_pin_expires_at');
            });
        }
    }
};
