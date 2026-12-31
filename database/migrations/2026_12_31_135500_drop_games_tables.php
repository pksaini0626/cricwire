<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('squad_battle_picks');
        Schema::dropIfExists('squad_battles');
        Schema::dropIfExists('toss_predictions');
        Schema::dropIfExists('battles');
    }

    public function down(): void
    {
        // Games feature permanently removed. Restore from database backup if needed.
    }
};
