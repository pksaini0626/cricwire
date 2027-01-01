<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_organizer_profiles') && ! Schema::hasColumn('local_organizer_profiles', 'banner_path')) {
            Schema::table('local_organizer_profiles', function (Blueprint $table) {
                $table->string('banner_path', 255)->nullable()->after('avatar');
            });
        }

        if (! Schema::hasTable('local_organizer_followers')) {
            Schema::create('local_organizer_followers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organizer_profile_id')
                    ->constrained('local_organizer_profiles')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['organizer_profile_id', 'user_id'], 'org_follower_unique');
            });
        }

        if (! Schema::hasTable('local_organizer_reviews')) {
            Schema::create('local_organizer_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organizer_profile_id')
                    ->constrained('local_organizer_profiles')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->unsignedTinyInteger('rating');
                $table->text('review')->nullable();
                $table->timestamps();

                $table->unique(['organizer_profile_id', 'user_id'], 'org_review_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_organizer_reviews');
        Schema::dropIfExists('local_organizer_followers');

        if (Schema::hasTable('local_organizer_profiles') && Schema::hasColumn('local_organizer_profiles', 'banner_path')) {
            Schema::table('local_organizer_profiles', function (Blueprint $table) {
                $table->dropColumn('banner_path');
            });
        }
    }
};
