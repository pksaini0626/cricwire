<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('local_teams')) {
            Schema::create('local_teams', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('city', 100)->nullable();
                $table->string('state', 100)->nullable();
                $table->foreignId('captain_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('vice_captain_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('local_team_members')) {
            Schema::create('local_team_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role_in_team', 30)->default('player');
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['local_team_id', 'user_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_team_members');
        Schema::dropIfExists('local_teams');
    }
};
