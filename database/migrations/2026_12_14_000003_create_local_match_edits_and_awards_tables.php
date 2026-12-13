<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('local_match_edits')) {
            Schema::create('local_match_edits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->foreignId('edited_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('edit_note', 500);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('local_tournament_awards')) {
            Schema::create('local_tournament_awards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->unique()->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('man_of_series_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_edits');
    }
};
