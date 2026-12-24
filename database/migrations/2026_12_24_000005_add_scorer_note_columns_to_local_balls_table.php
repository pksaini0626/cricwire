<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (! Schema::hasColumn('local_balls', 'scorer_note')) {
                    $table->string('scorer_note', 120)->nullable()->after('commentary');
                }
                if (! Schema::hasColumn('local_balls', 'note_added_by_user_id')) {
                    $table->foreignId('note_added_by_user_id')->nullable()->after('scorer_note')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('local_balls', 'note_added_by_role')) {
                    $table->string('note_added_by_role', 30)->nullable()->after('note_added_by_user_id');
                }
                if (! Schema::hasColumn('local_balls', 'note_updated_at')) {
                    $table->timestamp('note_updated_at')->nullable()->after('note_added_by_role');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (Schema::hasColumn('local_balls', 'note_added_by_user_id')) {
                    $table->dropConstrainedForeignId('note_added_by_user_id');
                }
                foreach (['scorer_note', 'note_added_by_role', 'note_updated_at'] as $col) {
                    if (Schema::hasColumn('local_balls', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
