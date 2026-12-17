<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_challenge_squads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_challenge_id')->constrained('team_challenges')->cascadeOnDelete();
            $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
            $table->foreignId('local_team_member_id')->constrained('local_team_members')->cascadeOnDelete();

            $table->string('selection_type', 20)->default('tentative'); // tentative, final
            $table->boolean('is_extra')->default(false);
            $table->foreignId('selected_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['team_challenge_id', 'local_team_id', 'local_team_member_id', 'selection_type'],
                'tcs_challenge_team_member_type_uq'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_challenge_squads');
    }
};
