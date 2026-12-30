<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_organizer_profiles')) {
            return;
        }

        Schema::create('local_organizer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('username', 24)->unique();
            $table->string('display_name', 120);
            $table->string('avatar')->nullable();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->boolean('show_district')->default(true);
            $table->text('about')->nullable();
            $table->string('contact_number', 20)->nullable();
            $table->string('whatsapp_number', 20)->nullable();
            $table->boolean('show_contact')->default(false);
            $table->boolean('show_whatsapp')->default(false);
            $table->string('instagram_url', 255)->nullable();
            $table->string('youtube_url', 255)->nullable();
            $table->string('facebook_url', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_organizer_profiles');
    }
};
