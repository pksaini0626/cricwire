<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenger_team_id')->constrained('local_teams')->cascadeOnDelete();
            $table->foreignId('opponent_team_id')->nullable()->constrained('local_teams')->nullOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();

            $table->string('mode', 20)->default('direct'); // direct, open
            $table->string('status', 40)->default('pending');

            $table->string('target_state', 100)->nullable();
            $table->string('target_district', 100)->nullable();

            $table->date('match_date');
            $table->time('start_time');
            $table->string('match_type', 40)->default('limited_overs');
            $table->unsignedSmallInteger('overs')->nullable();
            $table->unsignedTinyInteger('players_per_side')->default(11);
            $table->string('ball_type', 30)->default('leather');
            $table->string('pitch_type', 30)->nullable();

            $table->string('ground_choice', 30)->default('we_need_ground');
            $table->string('ground_name', 150)->nullable();
            $table->string('ground_address', 255)->nullable();

            $table->json('rules')->nullable();
            $table->text('rules_note')->nullable();

            $table->string('challenger_contact_name', 100);
            $table->string('challenger_contact_number', 25);
            $table->string('opponent_contact_name', 100)->nullable();
            $table->string('opponent_contact_number', 25)->nullable();
            $table->timestamp('contact_revealed_at')->nullable();

            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->foreignId('accepted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();

            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();

            $table->timestamp('challenger_squad_locked_at')->nullable();
            $table->timestamp('opponent_squad_locked_at')->nullable();

            $table->timestamps();

            $table->index(['challenger_team_id', 'status']);
            $table->index(['opponent_team_id', 'status']);
            $table->index(['mode', 'status', 'target_district']);
            $table->index('match_date');
            $table->index('expires_at');
            $table->index('created_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_challenges');
    }
};
