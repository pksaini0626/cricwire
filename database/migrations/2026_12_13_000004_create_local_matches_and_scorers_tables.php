<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_matches')) {
            Schema::create('local_matches', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organizer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('match_type', 20)->default('local');
                $table->unsignedSmallInteger('overs')->nullable();
                $table->string('status', 20)->default('scheduled');
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('local_match_scorers')) {
            Schema::create('local_match_scorers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('scorer_role', 20); // 'primary' | 'backup'
                $table->boolean('is_active')->default(false);
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->unique(['local_match_id', 'user_id']);
            });
        }

        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (!Schema::hasColumn('local_balls', 'scored_by_user_id')) {
                    $table->foreignId('scored_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }

                if (
                    Schema::hasColumn('local_balls', 'local_match_id')
                    && Schema::hasColumn('local_balls', 'innings_id')
                    && Schema::hasColumn('local_balls', 'ball_number')
                ) {
                    $table->unique(['local_match_id', 'innings_id', 'ball_number'], 'local_balls_match_innings_ball_unique');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_scorers');
        Schema::dropIfExists('local_matches');
    }
};
