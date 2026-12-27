<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('local_team_members', function (Blueprint $table) {
            if (! Schema::hasColumn('local_team_members', 'email')) {
                $table->string('email', 150)->nullable()->after('age');
            }
            if (! Schema::hasColumn('local_team_members', 'contact_number')) {
                $table->string('contact_number', 20)->nullable()->index()->after('email');
            }
            if (! Schema::hasColumn('local_team_members', 'invite_token')) {
                $table->string('invite_token', 64)->nullable()->unique()->after('contact_number');
            }
            if (! Schema::hasColumn('local_team_members', 'invite_token_expires_at')) {
                $table->timestamp('invite_token_expires_at')->nullable()->after('invite_token');
            }
            if (! Schema::hasColumn('local_team_members', 'invite_token_used_at')) {
                $table->timestamp('invite_token_used_at')->nullable()->after('invite_token_expires_at');
            }
            if (! Schema::hasColumn('local_team_members', 'claimed_via')) {
                $table->string('claimed_via', 32)->nullable()->after('invite_token_used_at');
            }
            if (! Schema::hasColumn('local_team_members', 'claimed_at')) {
                $table->timestamp('claimed_at')->nullable()->after('claimed_via');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('whatsapp_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('local_team_members', function (Blueprint $table) {
            $columns = [
                'email',
                'contact_number',
                'invite_token',
                'invite_token_expires_at',
                'invite_token_used_at',
                'claimed_via',
                'claimed_at',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('local_team_members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone_verified_at')) {
                $table->dropColumn('phone_verified_at');
            }
        });
    }
};
