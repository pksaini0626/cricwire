<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_cricket_reports')) {
            Schema::create('local_cricket_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('reporter_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('reported_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('local_tournament_id')->nullable()->constrained('local_tournaments')->nullOnDelete();
                $table->string('reason', 50);
                $table->text('details');
                $table->string('contact_info', 120)->nullable();
                $table->string('status', 20)->default('pending');
                $table->text('admin_note')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index('reported_user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('local_cricket_reports');
    }
};
