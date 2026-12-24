<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\User;
use App\Services\LocalMatchScorecardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchPhase3ConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function createFinishedTournamentMatch(): array
    {
        $organizer = User::factory()->create();
        $capA = User::factory()->create();
        $capB = User::factory()->create();
        $thirdUser = User::factory()->create();
        $scorer = User::factory()->create();

        $teamA = LocalTeam::create([
            'name' => 'Alpha XI',
            'slug' => 'alpha-' . uniqid(),
            'short_name' => 'ALP',
            'city' => 'Mumbai',
            'captain_user_id' => $capA->id,
        ]);
        $teamB = LocalTeam::create([
            'name' => 'Beta XI',
            'slug' => 'beta-' . uniqid(),
            'short_name' => 'BET',
            'city' => 'Mumbai',
            'captain_user_id' => $capB->id,
        ]);

        LocalTeamMember::create(['local_team_id' => $teamA->id, 'user_id' => $capA->id, 'player_name' => 'A1', 'is_verified' => true, 'status' => 'active']);
        LocalTeamMember::create(['local_team_id' => $teamB->id, 'user_id' => $capB->id, 'player_name' => 'B1', 'is_verified' => true, 'status' => 'active']);

        $tournament = LocalTournament::create([
            'organizer_id' => $organizer->id,
            'name' => 'City Cup',
            'slug' => 'city-cup-' . uniqid(),
            'category' => 'open',
            'ball_type' => 'leather',
            'pitch_type' => 'turf',
            'ground_city' => 'Mumbai',
            'state' => 'Maharashtra',
            'match_type' => 'limited_overs',
            'max_overs' => 2,
            'status' => 'ongoing',
        ]);

        DB::table('local_tournament_teams')->insert([
            [
                'local_tournament_id' => $tournament->id,
                'local_team_id' => $teamA->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'local_tournament_id' => $tournament->id,
                'local_team_id' => $teamB->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $match = LocalMatch::create([
            'source_type' => LocalMatch::SOURCE_TOURNAMENT,
            'tournament_id' => $tournament->id,
            'organizer_id' => $organizer->id,
            'public_id' => random_int(60000, 69999),
            'slug' => 'alpha-vs-beta-cup',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'team_a_captain_id' => $capA->id,
            'team_b_captain_id' => $capB->id,
            'overs' => 2,
            'max_overs' => 2,
            'players_per_side' => 11,
            'status' => LocalMatch::STATUS_PENDING_CONFIRMATION,
            'winner_team_id' => $teamB->id,
            'margin_type' => 'wickets',
            'margin_value' => 10,
            'balls_remaining' => 11,
            'result_text' => 'Beta XI won by 10 wickets, 11 balls remaining',
            'ended_at' => now(),
        ]);

        LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 10,
            'wickets' => 1,
            'legal_balls' => 12,
            'status' => 'completed',
        ]);

        LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 2,
            'batting_team_id' => $teamB->id,
            'bowling_team_id' => $teamA->id,
            'total_runs' => 12,
            'wickets' => 0,
            'legal_balls' => 1,
            'target_runs' => 11,
            'status' => 'completed',
        ]);

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $scorer->id,
            'scorer_role' => LocalMatchScorer::ROLE_PRIMARY,
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return compact('organizer', 'capA', 'capB', 'thirdUser', 'scorer', 'teamA', 'teamB', 'tournament', 'match');
    }

    public function test_both_captains_confirm_idempotently_and_third_user_blocked(): void
    {
        $s = $this->createFinishedTournamentMatch();

        // Third user cannot confirm or dispute
        Livewire::actingAs($s['thirdUser'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->assertSee('Result Pending Confirmation')
            ->call('confirmResult')
            ->assertForbidden();

        // Captain A confirms -> stays pending_confirmation, stats NOT updated yet
        Livewire::actingAs($s['capA'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('confirmResult')
            ->assertSet('match.status', LocalMatch::STATUS_PENDING_CONFIRMATION);

        $this->assertDatabaseHas('local_tournament_teams', [
            'local_tournament_id' => $s['tournament']->id,
            'local_team_id' => $s['teamB']->id,
            'matches_played' => 0,
            'points' => 0,
        ]);

        // Scorer cannot undo once a captain has confirmed
        Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']->fresh()])
            ->call('openUndoModal')
            ->assertSet('showUndoModal', false);

        // Captain B confirms -> match completes and stats update ONCE
        Livewire::actingAs($s['capB'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('confirmResult')
            ->assertSet('match.status', LocalMatch::STATUS_COMPLETED);

        $this->assertDatabaseHas('local_tournament_teams', [
            'local_tournament_id' => $s['tournament']->id,
            'local_team_id' => $s['teamB']->id,
            'matches_played' => 1,
            'wins' => 1,
            'points' => 2,
        ]);

        // Calling completeMatchIdempotently or auto-confirm again does NOT double-count stats
        app(LocalMatchScorecardService::class)->completeMatchIdempotently($s['match']->fresh());
        Artisan::call('local-matches:auto-confirm');

        $this->assertDatabaseHas('local_tournament_teams', [
            'local_tournament_id' => $s['tournament']->id,
            'local_team_id' => $s['teamB']->id,
            'matches_played' => 1,
            'wins' => 1,
            'points' => 2,
        ]);
    }

    public function test_dispute_blocks_completion_and_stats(): void
    {
        $s = $this->createFinishedTournamentMatch();

        Livewire::actingAs($s['capA'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->set('dispute_reason', 'Wrong boundary count in final over')
            ->call('disputeResult')
            ->assertSet('match.status', LocalMatch::STATUS_DISPUTED)
            ->assertSee('Disputed')
            ->assertSee('Wrong boundary count in final over');

        // Even if >6 hours pass, auto-confirm must NOT complete a disputed match
        $s['match']->update(['ended_at' => now()->subHours(7)]);
        Artisan::call('local-matches:auto-confirm');

        $this->assertSame(LocalMatch::STATUS_DISPUTED, $s['match']->fresh()->status);
        $this->assertDatabaseHas('local_tournament_teams', [
            'local_tournament_id' => $s['tournament']->id,
            'local_team_id' => $s['teamB']->id,
            'matches_played' => 0,
            'points' => 0,
        ]);
    }

    public function test_auto_confirm_after_6_hours_via_command(): void
    {
        $s = $this->createFinishedTournamentMatch();
        $s['match']->update(['ended_at' => now()->subHours(6)->subMinute()]);

        Artisan::call('local-matches:auto-confirm');

        $this->assertSame(LocalMatch::STATUS_COMPLETED, $s['match']->fresh()->status);
        $this->assertNotNull($s['match']->fresh()->stats_applied_at);
        $this->assertDatabaseHas('local_tournament_teams', [
            'local_tournament_id' => $s['tournament']->id,
            'local_team_id' => $s['teamB']->id,
            'matches_played' => 1,
            'points' => 2,
        ]);
    }
}
