<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalTournamentShow;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchAuditLog;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\User;
use App\Services\LocalCricketNrrService;
use App\Services\LocalMatchScorecardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LocalTournamentPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    private function createTournamentWithTwoTeams(array $tournamentOverrides = []): array
    {
        $organizer = User::factory()->create();
        $teamA = LocalTeam::create([
            'name' => 'Alpha XI',
            'slug' => 'alpha-xi-' . uniqid(),
            'created_by' => $organizer->id,
            'captain_user_id' => $organizer->id,
        ]);
        $teamB = LocalTeam::create([
            'name' => 'Beta XI',
            'slug' => 'beta-xi-' . uniqid(),
            'created_by' => $organizer->id,
            'captain_user_id' => $organizer->id,
        ]);

        $tournament = LocalTournament::create(array_merge([
            'organizer_id' => $organizer->id,
            'name' => 'Phase One Cup',
            'slug' => 'phase-one-cup-' . uniqid(),
            'category' => 'open',
            'ball_type' => 'tennis',
            'match_type' => 'limited_overs',
            'pitch_type' => 'turf',
            'max_overs' => 20,
            'players_per_side' => 11,
            'status' => 'live',
        ], $tournamentOverrides));

        $tournament->teams()->attach([$teamA->id, $teamB->id]);

        return [$organizer, $tournament, $teamA, $teamB];
    }

    public function test_at01_icc_all_out_rule_uses_full_quota_balls(): void
    {
        [$organizer, $tournament, $teamA, $teamB] = $this->createTournamentWithTwoTeams();

        $match = LocalMatch::create([
            'organizer_id' => $organizer->id,
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'match_type' => 'limited_overs',
            'overs' => 20,
            'max_overs' => 20,
            'players_per_side' => 11,
            'status' => 'completed',
            'winner_team_id' => $teamB->id,
            'margin_type' => 'wickets',
        ]);

        // Team A all-out (10 wickets) in 14.2 overs = 86 legal balls -> MUST count as 120 balls
        LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 100,
            'wickets' => 10,
            'legal_balls' => 86,
            'status' => 'completed',
        ]);

        // Team B chases 101 in 10.0 overs (60 balls)
        LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 2,
            'batting_team_id' => $teamB->id,
            'bowling_team_id' => $teamA->id,
            'total_runs' => 101,
            'wickets' => 2,
            'legal_balls' => 60,
            'status' => 'completed',
        ]);

        app(LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);

        $rowA = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $teamA->id)
            ->first();

        $this->assertEquals(120, (int) $rowA->total_balls_faced);
        $this->assertEquals(60, (int) $rowA->total_balls_bowled);
        $this->assertEquals(0, (int) $rowA->points);
    }

    public function test_at02_no_result_and_super_over_nrr_handling(): void
    {
        [$organizer, $tournament, $teamA, $teamB] = $this->createTournamentWithTwoTeams([
            'points_config' => ['win' => 2, 'tie' => 1, 'nr' => 1, 'loss' => 0],
        ]);

        // No Result match
        LocalMatch::create([
            'organizer_id' => $organizer->id,
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'match_type' => 'limited_overs',
            'overs' => 20,
            'max_overs' => 20,
            'status' => 'no_result',
        ]);

        // Super Over match (main match tied at 120/120; innings 3 super over must be ignored for NRR)
        $tieMatch = LocalMatch::create([
            'organizer_id' => $organizer->id,
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'match_type' => 'limited_overs',
            'overs' => 20,
            'max_overs' => 20,
            'players_per_side' => 11,
            'status' => 'completed',
            'winner_team_id' => $teamA->id,
            'result_resolution' => 'super_over',
        ]);

        LocalInning::create([
            'local_match_id' => $tieMatch->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 120,
            'wickets' => 5,
            'legal_balls' => 120,
            'status' => 'completed',
        ]);
        LocalInning::create([
            'local_match_id' => $tieMatch->id,
            'innings_number' => 2,
            'batting_team_id' => $teamB->id,
            'bowling_team_id' => $teamA->id,
            'total_runs' => 120,
            'wickets' => 6,
            'legal_balls' => 120,
            'status' => 'completed',
        ]);
        // Super over inning 3 — must NOT be added to NRR
        LocalInning::create([
            'local_match_id' => $tieMatch->id,
            'innings_number' => 3,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 18,
            'wickets' => 0,
            'legal_balls' => 6,
            'status' => 'completed',
        ]);

        app(LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);

        $rowA = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $teamA->id)
            ->first();

        $this->assertEquals(2, (int) $rowA->matches_played);
        $this->assertEquals(1, (int) $rowA->no_results);
        $this->assertEquals(1, (int) $rowA->wins);
        $this->assertEquals(3, (int) $rowA->points); // 1 (NR) + 2 (Super Over win)
        $this->assertEquals(120, (int) $rowA->total_runs_scored);
        $this->assertEquals(120, (int) $rowA->total_balls_faced);
        $this->assertEquals(0.0, (float) $rowA->net_run_rate);
    }

    public function test_at03_only_organiser_can_unlock_completed_match_and_logs_audit(): void
    {
        [$organizer, $tournament, $teamA, $teamB] = $this->createTournamentWithTwoTeams();
        $scorer = User::factory()->create();

        $match = LocalMatch::create([
            'organizer_id' => $organizer->id,
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'match_type' => 'limited_overs',
            'overs' => 20,
            'max_overs' => 20,
            'status' => 'completed',
            'winner_team_id' => $teamA->id,
        ]);

        $service = app(LocalMatchScorecardService::class);

        try {
            $service->unlockCompletedMatch($match, $scorer, 'Attempting unlock');
            $this->fail('Scorer should not be allowed to unlock completed match.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        $service->unlockCompletedMatch($match, $organizer, 'Fixing typo in score');
        $this->assertTrue(
            LocalMatchAuditLog::where('local_match_id', $match->id)
                ->where('user_id', $organizer->id)
                ->where('action', 'match_unlock')
                ->exists()
        );

        // Relock twice must NEVER double-count
        $service->relockCompletedMatch($match, $organizer, 'Done editing');
        $service->relockCompletedMatch($match, $organizer, 'Re-check');
        $this->assertEquals(
            1,
            LocalMatchAuditLog::where('local_match_id', $match->id)->where('action', 'match_unlock')->count()
        );
    }

    public function test_at04_unauthorized_user_cannot_submit_join_request_for_another_team(): void
    {
        [$organizer, $tournament, $teamA] = $this->createTournamentWithTwoTeams();
        $stranger = User::factory()->create();

        $this->actingAs($stranger);

        Livewire::test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->set('entry_team_id', $teamA->id)
            ->set('captain_contact_number', '9876543210')
            ->call('submitJoinRequest')
            ->assertForbidden();
    }
}
