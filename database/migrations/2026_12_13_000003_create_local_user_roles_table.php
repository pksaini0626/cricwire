<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_user_roles')) {
            Schema::create('local_user_roles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 30);
                $table->timestamps();

                $table->unique(['user_id', 'role']);
            });
        }

        if (Schema::hasTable('local_teams') && !Schema::hasColumn('local_teams', 'created_by')) {
            Schema::table('local_teams', function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_teams') && Schema::hasColumn('local_teams', 'created_by')) {
            Schema::table('local_teams', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }

        Schema::dropIfExists('local_user_roles');
    }
};
