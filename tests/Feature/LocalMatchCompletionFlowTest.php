<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchCompletionFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createAcceptanceMatchSetup(): array
    {
        $organizer = User::factory()->create();
        $captainA = User::factory()->create();
        $captainB = User::factory()->create();
        $scorer = User::factory()->create();

        $raviWarriors = LocalTeam::create([
            'name' => 'Ravi Warriors',
            'slug' => 'ravi-warriors',
            'short_name' => 'RW',
            'city' => 'Mumbai',
            'captain_user_id' => $captainA->id,
        ]);

        $prashantStrikers = LocalTeam::create([
            'name' => 'Prashant Strikers',
            'slug' => 'prashant-strikers',
            'short_name' => 'PS',
            'city' => 'Mumbai',
            'captain_user_id' => $captainB->id,
        ]);

        $rw1 = LocalTeamMember::create([
            'local_team_id' => $raviWarriors->id,
            'user_id' => $captainA->id,
            'player_name' => 'Ravi Kumar',
            'is_verified' => true,
            'status' => 'active',
        ]);
        $rw2 = LocalTeamMember::create([
            'local_team_id' => $raviWarriors->id,
            'player_name' => 'Amit Patel',
            'is_verified' => false,
            'status' => 'active',
        ]);
        $rw3 = LocalTeamMember::create([
            'local_team_id' => $raviWarriors->id,
            'player_name' => 'Suresh Raina',
            'is_verified' => false,
            'status' => 'active',
        ]);

        $ps1 = LocalTeamMember::create([
            'local_team_id' => $prashantStrikers->id,
            'user_id' => $captainB->id,
            'player_name' => 'Prashant Verma',
            'is_verified' => true,
            'status' => 'active',
        ]);
        $ps2 = LocalTeamMember::create([
            'local_team_id' => $prashantStrikers->id,
            'player_name' => 'Karan Singh',
            'is_verified' => false,
            'status' => 'active',
        ]);

        $match = LocalMatch::create([
            'source_type' => LocalMatch::SOURCE_CHALLENGE,
            'source_id' => 9001,
            'public_id' => 54999,
            'slug' => 'ravi-warriors-vs-prashant-strikers',
            'organizer_id' => $organizer->id,
            'creator_id' => $organizer->id,
            'team_a_id' => $raviWarriors->id,
            'team_b_id' => $prashantStrikers->id,
            'team_a_captain_id' => $captainA->id,
            'team_b_captain_id' => $captainB->id,
            'overs' => 10,
            'max_overs' => 10,
            'players_per_side' => 11,
            'status' => LocalMatch::STATUS_SCHEDULED,
            'toss_status' => LocalMatch::TOSS_PENDING,
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'ground_name' => 'Wankhede Local',
            'ground_address' => 'Marine Drive',
        ]);

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $scorer->id,
            'scorer_role' => LocalMatchScorer::ROLE_PRIMARY,
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return compact(
            'organizer', 'scorer', 'raviWarriors', 'prashantStrikers',
            'rw1', 'rw2', 'rw3', 'ps1', 'ps2', 'match'
        );
    }

    public function test_full_acceptance_scenario_and_scorecard_and_status_badges(): void
    {
        $s = $this->createAcceptanceMatchSetup();

        // Seed a stale live break cache to verify it gets cleared and never leaks
        Cache::put("local_match_live_status:{$s['match']->id}", [
            'type' => 'innings_break',
            'label' => 'Innings Break',
        ], now()->addHours(12));

        // 1. Toss & Start 1st Innings (Ravi Warriors bat first)
        $score = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['raviWarriors']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $s['rw1']->id)
            ->set('startNonStrikerId', $s['rw2']->id)
            ->set('startBowlerId', $s['ps1']->id)
            ->call('confirmStartInnings')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        // Score 14/1 in 1st innings (6, 4, 4, W) then finish remaining balls to 10 overs
        $score->call('scoreBall', 6)
            ->call('scoreBall', 4)
            ->call('scoreBall', 4)
            ->call('openWicketModal')
            ->set('wicketType', 'Bowled')
            ->set('newBatsmanMemberId', $s['rw3']->id)
            ->call('confirmWicket');

        // Fast-forward remaining 56 legal balls as 0s (changing bowler each over)
        $bowlers = [$s['ps2']->id, $s['ps1']->id];
        for ($ball = 5; $ball <= 60; $ball++) {
            $score->call('scoreBall', 0);
            if ($ball < 60 && $ball % 6 === 0) {
                $nextBowlerId = $bowlers[(int) (($ball / 6) % 2)];
                $score->set('nextBowlerMemberId', $nextBowlerId)
                    ->call('confirmNextBowler');
            }
        }

        $score->assertSet('match.status', LocalMatch::STATUS_INNINGS_BREAK);

        $firstInning = LocalInning::where('local_match_id', $s['match']->id)
            ->where('innings_number', 1)
            ->first();
        $this->assertNotNull($firstInning);
        $this->assertSame(14, (int) $firstInning->total_runs);
        $this->assertSame(1, (int) $firstInning->wickets);

        // 2. Start 2nd Innings: verify battingSquad is Prashant Strikers ONLY, bowlingSquad is Ravi Warriors ONLY
        $score->call('openStartMatchModal')
            ->assertViewHas('battingSquad', function ($squad) use ($s) {
                return $squad->pluck('local_team_id')->unique()->all() === [$s['prashantStrikers']->id];
            })
            ->assertViewHas('bowlingSquad', function ($squad) use ($s) {
                return $squad->pluck('local_team_id')->unique()->all() === [$s['raviWarriors']->id];
            })
            ->set('startStrikerId', $s['ps1']->id)
            ->set('startNonStrikerId', $s['ps2']->id)
            ->set('startBowlerId', $s['rw1']->id)
            ->call('confirmStartInnings')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        // 3. Score 6, 6, 4 -> 16/0 -> match finishes in pending_confirmation
        $score->call('scoreBall', 6)
            ->call('scoreBall', 6)
            ->call('scoreBall', 4)
            ->assertSet('match.status', LocalMatch::STATUS_PENDING_CONFIRMATION)
            ->assertSee('Prashant Strikers won by 10 wickets, 57 balls remaining')
            ->assertDontSee('Resume Match');

        // Confirm by both captains to complete
        $scorecardService = app(\App\Services\LocalMatchScorecardService::class);
        $matchFresh = $s['match']->fresh();
        $scorecardService->confirmByCaptain($matchFresh, $s['match']->teamACaptain);
        $scorecardService->confirmByCaptain($matchFresh->fresh(), $s['match']->teamBCaptain);

        $this->assertDatabaseHas('local_matches', [
            'id' => $s['match']->id,
            'status' => LocalMatch::STATUS_COMPLETED,
            'winner_team_id' => $s['prashantStrikers']->id,
            'margin_type' => 'wickets',
            'margin_value' => 10,
            'balls_remaining' => 57,
            'result_text' => 'Prashant Strikers won by 10 wickets, 57 balls remaining',
        ]);

        // Even if a stale cache key somehow existed, public page must only show Completed
        Cache::put("local_match_live_status:{$s['match']->id}", [
            'type' => 'innings_break',
            'label' => 'Innings Break',
        ], now()->addHours(12));

        // 4. Public match page checks
        Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->assertSee('Completed')
            ->assertDontSee('Innings Break')
            ->assertSee('Prashant Strikers won by 10 wickets, 57 balls remaining')
            ->assertDontSee('Match not started yet.')
            ->assertSee('Ravi Warriors')
            ->assertSee('Prashant Strikers')
            ->assertSee('14/1')
            ->assertSee('16/0')
            ->assertSee('Target: 15')
            ->assertSee('Fall of Wickets:')
            ->assertSee('Extras:');
    }

    public function test_tied_match_stores_no_winner_and_match_tied_text(): void
    {
        $s = $this->createAcceptanceMatchSetup();
        $s['match']->update(['overs' => 1, 'max_overs' => 1]);

        $score = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['raviWarriors']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $s['rw1']->id)
            ->set('startNonStrikerId', $s['rw2']->id)
            ->set('startBowlerId', $s['ps1']->id)
            ->call('confirmStartInnings');

        // 1st innings: 6 runs in 1 over
        $score->call('scoreBall', 6);
        for ($i = 0; $i < 5; $i++) {
            $score->call('scoreBall', 0);
        }
        $score->assertSet('match.status', LocalMatch::STATUS_INNINGS_BREAK);

        // 2nd innings: 6 runs in 1 over -> Tie
        $score->call('openStartMatchModal')
            ->set('startStrikerId', $s['ps1']->id)
            ->set('startNonStrikerId', $s['ps2']->id)
            ->set('startBowlerId', $s['rw1']->id)
            ->call('confirmStartInnings')
            ->call('scoreBall', 6);
        for ($i = 0; $i < 5; $i++) {
            $score->call('scoreBall', 0);
        }

        $score->assertSet('match.status', LocalMatch::STATUS_PENDING_CONFIRMATION)
            ->assertSee('Match tied');

        $this->assertDatabaseHas('local_matches', [
            'id' => $s['match']->id,
            'status' => LocalMatch::STATUS_PENDING_CONFIRMATION,
            'winner_team_id' => null,
            'margin_type' => 'tie',
            'margin_value' => null,
            'balls_remaining' => null,
            'result_text' => 'Match tied',
        ]);
    }

    public function test_venue_time_0915_ist_persists_without_double_offset(): void
    {
        $s = $this->createAcceptanceMatchSetup();
        $s['match']->update(['status' => LocalMatch::STATUS_VENUE_PENDING]);

        $futureDate = now('Asia/Kolkata')->addDays(2)->format('Y-m-d');

        $show = Livewire::actingAs($s['organizer'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->set('venue_date', $futureDate)
            ->set('venue_time', '09:15')
            ->set('ground_name', 'Shivaji Park')
            ->set('ground_address', 'Dadar West')
            ->set('venue_state', 'Maharashtra')
            ->set('venue_city', 'Mumbai')
            ->call('saveVenue')
            ->assertHasNoErrors()
            ->assertSet('venue_time', '09:15')
            ->assertSee('09:15 AM IST');

        // Reopen fresh component (simulating page refresh + opening edit form)
        Livewire::actingAs($s['organizer'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->assertSet('venue_date', $futureDate)
            ->assertSet('venue_time', '09:15')
            ->assertSee('09:15 AM IST');
    }
}
