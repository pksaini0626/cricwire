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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'captain_username')) {
                $table->string('captain_username', 24)->nullable()->unique()->after('name');
            }

            if (!Schema::hasColumn('users', 'state')) {
                $table->string('state', 100)->nullable()->after('captain_username');
            }

            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city', 100)->nullable()->after('state');
            }

            if (!Schema::hasColumn('users', 'age')) {
                $table->unsignedTinyInteger('age')->nullable()->after('city');
            }

            if (!Schema::hasColumn('users', 'batting_style')) {
                $table->string('batting_style', 40)->nullable()->after('age');
            }

            if (!Schema::hasColumn('users', 'bowling_style')) {
                $table->string('bowling_style', 50)->nullable()->after('batting_style');
            }

            if (!Schema::hasColumn('users', 'playing_role')) {
                $table->string('playing_role', 30)->nullable()->after('bowling_style');
            }

            if (!Schema::hasColumn('users', 'instagram_url')) {
                $table->string('instagram_url', 255)->nullable()->after('playing_role');
            }

            if (!Schema::hasColumn('users', 'facebook_url')) {
                $table->string('facebook_url', 255)->nullable()->after('instagram_url');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'facebook_url',
                'instagram_url',
                'playing_role',
                'bowling_style',
                'batting_style',
                'age',
                'city',
                'state',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
