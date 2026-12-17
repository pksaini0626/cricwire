<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('local_match_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
            $table->string('type', 20); // reschedule | cancel
            $table->date('proposed_date')->nullable();
            $table->string('proposed_time', 10)->nullable();
            $table->text('reason');
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['local_match_id', 'status']);
        });

        Schema::create('local_match_stream_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255);
            $table->string('status', 20)->default('open'); // open | resolved
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_match_stream_reports');
        Schema::dropIfExists('local_match_change_requests');
    }
};
