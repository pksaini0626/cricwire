<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_teams', function (Blueprint $table) {
            if (!Schema::hasColumn('local_teams', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('state');
            }
            if (!Schema::hasColumn('local_teams', 'coach_name')) {
                $table->string('coach_name', 120)->nullable()->after('vice_captain_user_id');
            }
            if (!Schema::hasColumn('local_teams', 'created_by_user_id')) {
                $table->foreignId('created_by_user_id')->nullable()->after('coach_name')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('local_teams', 'slug')) {
                $table->string('slug', 180)->nullable()->unique()->after('name');
            }
            if (!Schema::hasColumn('local_teams', 'team_token')) {
                $table->string('team_token', 64)->nullable()->unique()->after('slug');
            }
        });

        Schema::table('local_team_members', function (Blueprint $table) {
            if (!Schema::hasColumn('local_team_members', 'player_name')) {
                $table->string('player_name', 120)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('local_team_members', 'is_verified')) {
                $table->boolean('is_verified')->default(true)->after('player_name');
            }
            if (!Schema::hasColumn('local_team_members', 'playing_role')) {
                $table->string('playing_role', 40)->nullable()->after('role_in_team');
            }
            if (!Schema::hasColumn('local_team_members', 'age')) {
                $table->unsignedTinyInteger('age')->nullable()->after('playing_role');
            }
        });

        // Make user_id nullable for unverified (name-only) players
        Schema::table('local_team_members', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('local_teams', function (Blueprint $table) {
            $cols = ['logo_path', 'coach_name', 'created_by_user_id', 'slug', 'team_token'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('local_teams', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('local_team_members', function (Blueprint $table) {
            foreach (['player_name', 'is_verified', 'playing_role'] as $col) {
                if (Schema::hasColumn('local_team_members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
