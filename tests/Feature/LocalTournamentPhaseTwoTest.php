<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchAuditLog;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\User;
use App\Services\LocalMatchScorecardService;
use App\Services\OverlaySnapshotPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LocalTournamentPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    private function createMatchFixture(?LocalTournament $tournament = null, ?User $organizer = null, array $matchOverrides = []): array
    {
        $organizer = $organizer ?: User::factory()->create();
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

        if ($tournament) {
            $tournament->teams()->syncWithoutDetaching([$teamA->id, $teamB->id]);
        }

        $match = LocalMatch::create(array_merge([
            'organizer_id' => $organizer->id,
            'tournament_id' => $tournament?->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'match_type' => 'limited_overs',
            'overs' => 20,
            'max_overs' => 20,
            'players_per_side' => 11,
            'status' => LocalMatch::STATUS_LIVE,
        ], $matchOverrides));

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $organizer->id,
            'scorer_role' => 'organizer',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return [$organizer, $match, $teamA, $teamB];
    }

    private function createTournament(User $organizer): LocalTournament
    {
        return LocalTournament::create([
            'organizer_id' => $organizer->id,
            'name' => 'Phase Two Cup',
            'slug' => 'phase-two-cup-' . uniqid(),
            'category' => 'open',
            'ball_type' => 'tennis',
            'match_type' => 'limited_overs',
            'pitch_type' => 'turf',
            'max_overs' => 20,
            'players_per_side' => 11,
            'status' => 'live',
        ]);
    }

    public function test_at05_completing_tournament_match_triggers_nrr_rebuild_and_standalone_skips(): void
    {
        $organizer = User::factory()->create();
        $tournament = $this->createTournament($organizer);

        [$organizer, $tMatch, $teamA, $teamB] = $this->createMatchFixture($tournament, $organizer);
        LocalInning::create([
            'local_match_id' => $tMatch->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 150,
            'wickets' => 5,
            'legal_balls' => 120,
            'status' => 'completed',
        ]);
        LocalInning::create([
            'local_match_id' => $tMatch->id,
            'innings_number' => 2,
            'batting_team_id' => $teamB->id,
            'bowling_team_id' => $teamA->id,
            'total_runs' => 120,
            'wickets' => 10,
            'legal_balls' => 90,
            'status' => 'completed',
        ]);

        app(LocalMatchScorecardService::class)->calculateAndStoreResult($tMatch, false);

        $rowA = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $teamA->id)
            ->first();

        $this->assertEquals(1, (int) $rowA->matches_played);
        $this->assertEquals(1, (int) $rowA->wins);
        $this->assertEquals(2, (int) $rowA->points);
        $this->assertEquals(150, (int) $rowA->total_runs_scored);
        $this->assertEquals(120, (int) $rowA->total_balls_bowled);

        // Standalone match (tournament_id = null) must complete cleanly without touching tournament standings
        [, $sMatch, $sTeamA, $sTeamB] = $this->createMatchFixture(null, $organizer);
        LocalInning::create([
            'local_match_id' => $sMatch->id,
            'innings_number' => 1,
            'batting_team_id' => $sTeamA->id,
            'bowling_team_id' => $sTeamB->id,
            'total_runs' => 100,
            'wickets' => 4,
            'legal_balls' => 60,
            'status' => 'completed',
        ]);
        LocalInning::create([
            'local_match_id' => $sMatch->id,
            'innings_number' => 2,
            'batting_team_id' => $sTeamB->id,
            'bowling_team_id' => $sTeamA->id,
            'total_runs' => 101,
            'wickets' => 2,
            'legal_balls' => 50,
            'status' => 'completed',
        ]);

        $completedStandalone = app(LocalMatchScorecardService::class)->calculateAndStoreResult($sMatch, false);
        $this->assertEquals(LocalMatch::STATUS_COMPLETED, $completedStandalone->status);

        $rowAAfter = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $teamA->id)
            ->first();
        $this->assertEquals(1, (int) $rowAAfter->matches_played);
    }

    public function test_at06_undo_updates_scorecard_and_standings_and_blocks_locked_completed_edits(): void
    {
        $organizer = User::factory()->create();
        $tournament = $this->createTournament($organizer);
        [$organizer, $match, $teamA, $teamB] = $this->createMatchFixture($tournament, $organizer);

        $inn1 = LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 0,
            'wickets' => 0,
            'legal_balls' => 0,
            'status' => 'live',
        ]);

        $this->actingAs($organizer);

        $component = Livewire::test(LocalMatchScore::class, ['match' => $match])
            ->set('strikerName', 'Rohit')
            ->set('nonStrikerName', 'Virat')
            ->set('bowlerName', 'Bumrah')
            ->call('scoreBall', 4, null, false, 'key-ball-1')
            ->call('scoreBall', 6, null, false, 'key-ball-2');

        $inn1->refresh();
        $this->assertEquals(10, (int) $inn1->total_runs);
        $this->assertEquals(2, (int) $inn1->legal_balls);

        // Undo last ball (6) -> runs become 4, legal_balls becomes 1, audit log created
        $component->call('undoLastBall');
        $inn1->refresh();
        $this->assertEquals(4, (int) $inn1->total_runs);
        $this->assertEquals(1, (int) $inn1->legal_balls);
        $this->assertTrue(
            LocalMatchAuditLog::where('local_match_id', $match->id)
                ->where('action', 'ball_undo')
                ->exists()
        );

        // Lock match as completed
        $match->update([
            'status' => LocalMatch::STATUS_COMPLETED,
            'is_edit_unlocked' => false,
        ]);

        // Assert lock guard rejects edits while completed and locked
        try {
            app(LocalMatchScorecardService::class)->assertTournamentMatchEditable($match->fresh(), $organizer);
            $this->fail('Locked completed tournament match must reject edits.');
        } catch (HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }

        // Organiser unlocks -> edit allowed
        app(LocalMatchScorecardService::class)->unlockCompletedMatch($match->fresh(), $organizer, 'Correcting score');
        app(LocalMatchScorecardService::class)->assertTournamentMatchEditable($match->fresh(), $organizer);
        $this->assertTrue(true);
    }

    public function test_at07_duplicate_ball_submission_with_same_idempotency_key_does_not_double_count(): void
    {
        $organizer = User::factory()->create();
        $tournament = $this->createTournament($organizer);
        [$organizer, $match, $teamA, $teamB] = $this->createMatchFixture($tournament, $organizer);

        $inn1 = LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 0,
            'wickets' => 0,
            'legal_balls' => 0,
            'status' => 'live',
        ]);

        $this->actingAs($organizer);

        Livewire::test(LocalMatchScore::class, ['match' => $match])
            ->set('strikerName', 'Player 1')
            ->set('nonStrikerName', 'Player 2')
            ->set('bowlerName', 'Bowler 1')
            ->call('scoreBall', 4, null, false, 'idem-abc-123')
            ->call('scoreBall', 4, null, false, 'idem-abc-123');

        $inn1->refresh();
        $this->assertEquals(4, (int) $inn1->total_runs);
        $this->assertEquals(1, (int) $inn1->legal_balls);
        $this->assertEquals(1, LocalBall::where('local_match_id', $match->id)->where('idempotency_key', 'idem-abc-123')->count());
    }

    public function test_at08_overlay_endpoint_validates_token_and_leaks_zero_private_fields(): void
    {
        $organizer = User::factory()->create(['email' => 'secret-organiser@example.com']);
        $tournament = $this->createTournament($organizer);
        [$organizer, $match, $teamA, $teamB] = $this->createMatchFixture($tournament, $organizer);

        LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 45,
            'wickets' => 1,
            'legal_balls' => 30,
            'status' => 'live',
        ]);

        // Missing token -> 403
        $this->get(route('overlay.match.show', ['match' => $match->id]))->assertForbidden();
        $this->getJson(route('overlay.match.data', ['match' => $match->id]))->assertForbidden();

        // Invalid token -> 403
        $this->get(route('overlay.match.show', ['match' => $match->id, 'token' => 'wrong-token']))->assertForbidden();
        $this->getJson(route('overlay.match.data', ['match' => $match->id, 'token' => 'wrong-token']))->assertForbidden();

        // Valid token -> 200 with strictly public JSON
        $publisher = app(OverlaySnapshotPublisher::class);
        $token = $publisher->ensureToken($match);

        $this->get(route('overlay.match.show', ['match' => $match->id, 'token' => $token]))
            ->assertOk()
            ->assertSee('background: transparent', false)
            ->assertSee('cricwire', false);

        $response = $this->getJson(route('overlay.match.data', ['match' => $match->id, 'token' => $token]));
        $response->assertOk()
            ->assertJsonPath('batting_team', 'Alpha XI')
            ->assertJsonPath('score', 45)
            ->assertJsonPath('wickets', 1)
            ->assertJsonPath('overs', '5.0')
            ->assertJsonMissing(['email' => 'secret-organiser@example.com'])
            ->assertJsonMissingPath('organizer_id')
            ->assertJsonMissingPath('join_requests')
            ->assertJsonMissingPath('scorer_invite_token');

        // Rotate token -> old token immediately revoked (403), new token works (200)
        $newToken = $publisher->rotateToken($match->fresh());
        $this->getJson(route('overlay.match.data', ['match' => $match->id, 'token' => $token]))->assertForbidden();
        $this->getJson(route('overlay.match.data', ['match' => $match->id, 'token' => $newToken]))->assertOk();
    }
}
