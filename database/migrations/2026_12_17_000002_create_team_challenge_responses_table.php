<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_challenge_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_challenge_id')->constrained('team_challenges')->cascadeOnDelete();
            $table->foreignId('responding_team_id')->constrained('local_teams')->cascadeOnDelete();
            $table->foreignId('responded_by_user_id')->constrained('users')->cascadeOnDelete();

            $table->string('response_type', 20); // counter, interest
            $table->json('proposed_terms')->nullable();
            $table->text('message')->nullable();

            $table->string('contact_name', 100);
            $table->string('contact_number', 25);

            $table->string('status', 30)->default('pending'); // pending, accepted, selected, rejected, superseded, withdrawn, filled
            $table->timestamps();

            $table->index(['team_challenge_id', 'response_type', 'status'], 'tcr_challenge_type_status_idx');
            $table->index(['responding_team_id', 'status'], 'tcr_team_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_challenge_responses');
    }
};
