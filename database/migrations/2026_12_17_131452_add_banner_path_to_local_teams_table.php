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
        Schema::table('local_teams', function (Blueprint $table) {
            if (! Schema::hasColumn('local_teams', 'banner_path')) {
                $table->string('banner_path')->nullable()->after('logo_path');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('local_teams', function (Blueprint $table) {
            if (! Schema::hasColumn('local_teams', 'banner_path')) {
                $table->string('banner_path')->nullable()->after('logo_path');
            }
        });
    }
};
