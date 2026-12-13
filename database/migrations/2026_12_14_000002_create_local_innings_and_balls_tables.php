<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('local_innings')) {
            Schema::create('local_innings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->unsignedTinyInteger('innings_number')->default(1);
                $table->foreignId('batting_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('bowling_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->unsignedInteger('total_runs')->default(0);
                $table->unsignedTinyInteger('wickets')->default(0);
                $table->unsignedInteger('legal_balls')->default(0);
                $table->string('status', 20)->default('live');
                $table->timestamps();

                $table->unique(['local_match_id', 'innings_number']);
            });
        }

        if (! Schema::hasTable('local_balls')) {
            Schema::create('local_balls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->foreignId('innings_id')->constrained('local_innings')->cascadeOnDelete();
                $table->foreignId('scored_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('ball_number');
                $table->unsignedInteger('over_number')->default(0);
                $table->unsignedTinyInteger('ball_in_over')->default(1);
                $table->string('striker_name', 120)->nullable();
                $table->string('non_striker_name', 120)->nullable();
                $table->string('bowler_name', 120)->nullable();
                $table->unsignedTinyInteger('runs')->default(0);
                $table->unsignedTinyInteger('extras')->default(0);
                $table->string('extra_type', 20)->nullable(); // wide, noball
                $table->boolean('is_wicket')->default(false);
                $table->string('wicket_type', 30)->nullable();
                $table->string('commentary', 500)->nullable();
                $table->timestamps();

                $table->unique(['local_match_id', 'innings_id', 'ball_number']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_balls');
        Schema::dropIfExists('local_innings');
    }
};
