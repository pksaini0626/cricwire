<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            $table->timestamp('toss_scheduled_at')->nullable()->after('toss_decision');
            $table->string('scorer_invite_token', 64)->nullable()->unique()->after('scorer_id');
            $table->string('scorer_invite_pin', 4)->nullable()->after('scorer_invite_token');
            $table->timestamp('captain_reminder_sent_at')->nullable()->after('scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::table('local_matches', function (Blueprint $table) {
            $table->dropUnique(['scorer_invite_token']);
            $table->dropColumn([
                'toss_scheduled_at',
                'scorer_invite_token',
                'scorer_invite_pin',
                'captain_reminder_sent_at',
            ]);
        });
    }
};
