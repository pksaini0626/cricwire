<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('local_tournament_groups')) {
            Schema::create('local_tournament_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->string('name', 50);
                $table->unsignedInteger('display_order')->default(0);
                $table->timestamps();
                $table->unique(['local_tournament_id', 'name'], 'lt_groups_tournament_name_unique');
            });
        }

        if (!Schema::hasTable('local_tournament_squads')) {
            Schema::create('local_tournament_squads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('local_team_member_id')->constrained('local_team_members')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_locked')->default(false);
                $table->timestamp('locked_at')->nullable();
                $table->timestamps();
                $table->unique(['local_tournament_id', 'user_id'], 'lt_squads_tournament_user_unique');
            });
        }

        if (!Schema::hasTable('local_tournament_staff')) {
            Schema::create('local_tournament_staff', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('role', ['co_organiser', 'scorer', 'streamer']);
                $table->foreignId('assigned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['local_tournament_id', 'user_id', 'role'], 'lt_staff_tournament_user_role_unique');
            });
        }

        if (!Schema::hasTable('local_tournament_team_invitations')) {
            Schema::create('local_tournament_team_invitations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('local_team_id')->constrained('local_teams')->cascadeOnDelete();
                $table->foreignId('group_id')->nullable()->constrained('local_tournament_groups')->nullOnDelete();
                $table->foreignId('invited_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->string('message', 255)->nullable();
                $table->enum('status', ['pending', 'accepted', 'declined', 'cancelled'])->default('pending');
                $table->string('active_invite_key', 80)->nullable()->unique('lt_team_inv_active_key_unique');
                $table->foreignId('responded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('local_tournament_sponsors')) {
            Schema::create('local_tournament_sponsors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->string('name', 120);
                $table->enum('tier', ['title', 'powered_by', 'associate', 'broadcast'])->default('associate');
                $table->string('logo_path')->nullable();
                $table->string('banner_path')->nullable();
                $table->string('website_url')->nullable();
                $table->string('tagline', 160)->nullable();
                $table->unsignedInteger('display_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('show_on_matches')->default(true);
                $table->boolean('show_on_ticker')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('local_tournament_followers')) {
            Schema::create('local_tournament_followers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_tournament_id')->constrained('local_tournaments')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->boolean('notify_next_match')->default(true);
                $table->timestamps();
                $table->unique(['local_tournament_id', 'user_id'], 'lt_followers_tournament_user_unique');
            });
        }

        if (!Schema::hasTable('local_match_audit_logs')) {
            Schema::create('local_match_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('local_match_id')->constrained('local_matches')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('role', 30);
                $table->enum('action', ['ball_edit', 'ball_undo', 'match_unlock', 'match_relock', 'result_override', 'delay_change']);
                $table->json('before_payload')->nullable();
                $table->json('after_payload')->nullable();
                $table->string('reason', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (Schema::hasTable('local_tournaments')) {
            Schema::table('local_tournaments', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournaments', 'format_type')) {
                    $table->string('format_type', 30)->default('league');
                }
                if (!Schema::hasColumn('local_tournaments', 'points_config')) {
                    $table->json('points_config')->nullable();
                }
                if (!Schema::hasColumn('local_tournaments', 'tiebreaker_order')) {
                    $table->json('tiebreaker_order')->nullable();
                }
                if (!Schema::hasColumn('local_tournaments', 'entry_fee_amount')) {
                    $table->unsignedInteger('entry_fee_amount')->default(0);
                }
                if (!Schema::hasColumn('local_tournaments', 'entry_fee_upi_id')) {
                    $table->string('entry_fee_upi_id', 100)->nullable();
                }
                if (!Schema::hasColumn('local_tournaments', 'entry_fee_qr_path')) {
                    $table->string('entry_fee_qr_path')->nullable();
                }
                if (!Schema::hasColumn('local_tournaments', 'plan_tier')) {
                    $table->string('plan_tier', 20)->default('free');
                }
                if (!Schema::hasColumn('local_tournaments', 'default_scoring_delay_seconds')) {
                    $table->unsignedSmallInteger('default_scoring_delay_seconds')->default(0);
                }
            });
        }

        if (Schema::hasTable('local_tournament_teams')) {
            Schema::table('local_tournament_teams', function (Blueprint $table) {
                if (!Schema::hasColumn('local_tournament_teams', 'group_id')) {
                    $table->foreignId('group_id')->nullable()->constrained('local_tournament_groups')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_tournament_teams', 'entry_fee_status')) {
                    $table->string('entry_fee_status', 20)->default('waived');
                }
                if (!Schema::hasColumn('local_tournament_teams', 'entry_fee_confirmed_at')) {
                    $table->timestamp('entry_fee_confirmed_at')->nullable();
                }
                if (!Schema::hasColumn('local_tournament_teams', 'entry_fee_ref')) {
                    $table->string('entry_fee_ref', 100)->nullable();
                }
            });
        }

        if (Schema::hasTable('local_matches')) {
            Schema::table('local_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('local_matches', 'group_id')) {
                    $table->foreignId('group_id')->nullable()->constrained('local_tournament_groups')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'stage_type')) {
                    $table->string('stage_type', 30)->default('league');
                }
                if (!Schema::hasColumn('local_matches', 'bracket_slot')) {
                    $table->unsignedSmallInteger('bracket_slot')->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'team_a_placeholder')) {
                    $table->string('team_a_placeholder', 80)->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'team_b_placeholder')) {
                    $table->string('team_b_placeholder', 80)->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'next_match_id')) {
                    $table->foreignId('next_match_id')->nullable()->constrained('local_matches')->nullOnDelete();
                }
                if (!Schema::hasColumn('local_matches', 'next_match_slot')) {
                    $table->string('next_match_slot', 5)->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'result_resolution')) {
                    $table->string('result_resolution', 30)->default('normal');
                }
                if (!Schema::hasColumn('local_matches', 'scoring_delay_seconds')) {
                    $table->unsignedSmallInteger('scoring_delay_seconds')->default(0);
                }
                if (!Schema::hasColumn('local_matches', 'ticker_token')) {
                    $table->string('ticker_token', 64)->nullable()->unique('lm_ticker_token_unique');
                }
                if (!Schema::hasColumn('local_matches', 'ticker_theme')) {
                    $table->string('ticker_theme', 40)->default('cricwire_classic');
                }
                if (!Schema::hasColumn('local_matches', 'ticker_layout')) {
                    $table->string('ticker_layout', 20)->default('landscape_16_9');
                }
                if (!Schema::hasColumn('local_matches', 'ticker_primary_color')) {
                    $table->string('ticker_primary_color', 20)->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'ticker_animation_mode')) {
                    $table->string('ticker_animation_mode', 15)->default('auto');
                }
                if (!Schema::hasColumn('local_matches', 'ticker_manual_event')) {
                    $table->string('ticker_manual_event', 30)->nullable();
                }
                if (!Schema::hasColumn('local_matches', 'ticker_manual_event_at')) {
                    $table->timestamp('ticker_manual_event_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('local_balls')) {
            Schema::table('local_balls', function (Blueprint $table) {
                if (!Schema::hasColumn('local_balls', 'is_four')) {
                    $table->boolean('is_four')->default(false);
                }
                if (!Schema::hasColumn('local_balls', 'is_six')) {
                    $table->boolean('is_six')->default(false);
                }
                if (!Schema::hasColumn('local_balls', 'visible_at')) {
                    $table->timestamp('visible_at')->nullable()->index('lb_visible_at_idx');
                }
            });

            $inningCol = Schema::hasColumn('local_balls', 'local_inning_id') ? 'local_inning_id' : (Schema::hasColumn('local_balls', 'innings_id') ? 'innings_id' : null);
            if ($inningCol) {
                Schema::table('local_balls', function (Blueprint $table) use ($inningCol) {
                    $table->index([$inningCol, 'visible_at'], 'lb_inning_visible_at_idx');
                    if (Schema::hasColumn('local_balls', 'striker_member_id')) {
                        $table->index([$inningCol, 'striker_member_id'], 'lb_inning_striker_idx');
                    }
                    if (Schema::hasColumn('local_balls', 'bowler_member_id')) {
                        $table->index([$inningCol, 'bowler_member_id'], 'lb_inning_bowler_idx');
                    }
                    if (Schema::hasColumn('local_balls', 'fielder_member_id')) {
                        $table->index([$inningCol, 'fielder_member_id'], 'lb_inning_fielder_idx');
                    }
                });
            }

            // Mandatory Historical Backfill
            DB::table('local_balls')
                ->where('runs', 4)
                ->where(function ($q) {
                    $q->whereNull('extra_type')
                        ->orWhereIn('extra_type', ['', 'none', 'no_ball', 'noball']);
                })
                ->update(['is_four' => true]);

            DB::table('local_balls')
                ->where('runs', 6)
                ->where(function ($q) {
                    $q->whereNull('extra_type')
                        ->orWhereIn('extra_type', ['', 'none', 'no_ball', 'noball']);
                })
                ->update(['is_six' => true]);

            DB::table('local_balls')
                ->whereNull('visible_at')
                ->update(['visible_at' => DB::raw('created_at')]);
        }
    }

    public function down(): void
    {
        // Additive migration — keep production data safe
    }
};
