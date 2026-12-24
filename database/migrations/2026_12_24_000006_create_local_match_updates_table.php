<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('local_match_updates')) {
            Schema::create('local_match_updates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->string('type', 40);
                $table->string('message', 160)->nullable();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('created_by_role', 30)->nullable();
                $table->foreignId('after_ball_id')->nullable()->constrained('local_balls')->nullOnDelete();
                $table->timestamps();

                $table->index(['local_match_id', 'after_ball_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_updates');
    }
};
