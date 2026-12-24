<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalChallengeShow;
use App\Livewire\Pages\LocalMatchScore;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\TeamChallenge;
use App\Models\User;
use App\Services\TeamChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchPhase1SquadLockTest extends TestCase
{
    use RefreshDatabase;

    private function createChallengeAndMatch(int $playersPerSide, int $teamASize = 8, int $teamBSize = 8): array
    {
        Mail::fake();

        $capA = User::factory()->create();
        $capB = User::factory()->create();
        $thirdUser = User::factory()->create();
        $scorer = User::factory()->create();

        $teamA = LocalTeam::create([
            'name' => 'Team Alpha',
            'slug' => 'team-alpha-' . uniqid(),
            'short_name' => 'ALP',
            'city' => 'Mumbai',
            'captain_user_id' => $capA->id,
            'created_by_user_id' => $capA->id,
        ]);

        $teamB = LocalTeam::create([
            'name' => 'Team Beta',
            'slug' => 'team-beta-' . uniqid(),
            'short_name' => 'BET',
            'city' => 'Mumbai',
            'captain_user_id' => $capB->id,
            'created_by_user_id' => $capB->id,
        ]);

        $aMembers = collect();
        for ($i = 1; $i <= $teamASize; $i++) {
            $aMembers->push(LocalTeamMember::create([
                'local_team_id' => $teamA->id,
                'user_id' => $i === 1 ? $capA->id : null,
                'player_name' => "Alpha P{$i}",
                'is_verified' => $i === 1,
                'status' => 'active',
            ]));
        }

        $bMembers = collect();
        for ($i = 1; $i <= $teamBSize; $i++) {
            $bMembers->push(LocalTeamMember::create([
                'local_team_id' => $teamB->id,
                'user_id' => $i === 1 ? $capB->id : null,
                'player_name' => "Beta P{$i}",
                'is_verified' => $i === 1,
                'status' => 'active',
            ]));
        }

        $service = app(TeamChallengeService::class);
        $challenge = $service->createChallenge($capA, $teamA, [
            'mode' => TeamChallenge::MODE_DIRECT,
            'opponent_team_id' => $teamB->id,
            'target_state' => 'Maharashtra',
            'target_district' => 'Mumbai',
            'match_date' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d'),
            'start_time' => '09:00',
            'match_type' => 'limited_overs',
            'overs' => 5,
            'players_per_side' => $playersPerSide,
            'ball_type' => 'leather',
            'ground_choice' => TeamChallenge::GROUND_WE_NEED,
            'challenger_contact_name' => 'Cap A',
            'challenger_contact_number' => '9876543210',
        ]);

        $challenge = $service->acceptDirectChallenge($challenge, $capB, 'Cap B', '9876543211');
        $match = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->firstOrFail();

        $match->update(['status' => LocalMatch::STATUS_SCHEDULED]);

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $scorer->id,
            'scorer_role' => LocalMatchScorer::ROLE_PRIMARY,
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return compact('capA', 'capB', 'thirdUser', 'scorer', 'teamA', 'teamB', 'aMembers', 'bMembers', 'challenge', 'match', 'service');
    }

    public function test_7_vs_7_lock_count_validation_and_dynamic_label(): void
    {
        $s = $this->createChallengeAndMatch(7, 9, 9);

        Livewire::actingAs($s['capA'])
            ->test(LocalChallengeShow::class, ['challenge' => $s['challenge']])
            ->assertSee('Select Playing 7')
            ->assertDontSee('Playing XI');

        // Locking 6 fails
        try {
            $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $s['aMembers']->take(6)->pluck('id')->all());
            $this->fail('Expected ValidationException when locking 6 for 7v7');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('squad', $e->errors());
        }

        // Locking 8 fails
        try {
            $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $s['aMembers']->take(8)->pluck('id')->all());
            $this->fail('Expected ValidationException when locking 8 for 7v7');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('squad', $e->errors());
        }

        // Locking 7 passes
        $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $s['aMembers']->take(7)->pluck('id')->all());
        $this->assertNotNull($s['challenge']->fresh()->challenger_squad_locked_at);
    }

    public function test_third_user_cannot_lock_squad_and_locked_squad_cannot_change_after_toss(): void
    {
        $s = $this->createChallengeAndMatch(5, 8, 8);

        // Third user cannot lock
        try {
            $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['thirdUser'], $s['aMembers']->take(5)->pluck('id')->all());
            $this->fail('Expected ValidationException for third user');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('auth', $e->errors());
        }

        // Lock both teams
        $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $s['aMembers']->take(5)->pluck('id')->all());
        $s['service']->lockFinalSquad($s['challenge'], $s['teamB'], $s['capB'], $s['bMembers']->take(5)->pluck('id')->all());

        // Complete toss
        Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss');

        // Cannot unlock or re-lock after toss
        try {
            $s['service']->unlockFinalSquad($s['challenge']->fresh(), $s['teamA'], $s['capA']);
            $this->fail('Expected ValidationException after toss');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('squad', $e->errors());
        }
    }

    public function test_5_vs_5_full_flow_bench_isolation_all_out_at_4_and_margin_4_wickets(): void
    {
        $s = $this->createChallengeAndMatch(5, 8, 8);

        // Cannot start 1st innings before both squads are locked
        $score = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->assertSet('showStartModal', false);

        // Reset toss to allow locking squads
        $score->call('undoToss');

        $lockedA = $s['aMembers']->take(5)->pluck('id')->all();
        $benchA = $s['aMembers']->slice(5)->pluck('id')->all();
        $lockedB = $s['bMembers']->take(5)->pluck('id')->all();
        $benchB = $s['bMembers']->slice(5)->pluck('id')->all();

        $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $lockedA);
        $s['service']->lockFinalSquad($s['challenge'], $s['teamB'], $s['capB'], $lockedB);

        // Verify public squads tab shows Playing 5 and Bench 3
        Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('setTab', 'squads')
            ->assertSee('Playing Squad (5)')
            ->assertSee('Bench / Rest of Squad (3)');

        // Toss & Start 1st innings
        $score->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->assertSet('showStartModal', true)
            ->assertViewHas('battingSquad', fn ($sq) => $sq->pluck('id')->sort()->values()->all() === $lockedA)
            ->assertViewHas('bowlingSquad', fn ($sq) => $sq->pluck('id')->sort()->values()->all() === $lockedB);

        // Server rejects bench player
        $score->set('startStrikerId', $benchA[0])
            ->set('startNonStrikerId', $lockedA[1])
            ->set('startBowlerId', $lockedB[0])
            ->call('confirmStartInnings')
            ->assertSet('match.status', LocalMatch::STATUS_SCHEDULED);

        // Start with locked players
        $score->set('startStrikerId', $lockedA[0])
            ->set('startNonStrikerId', $lockedA[1])
            ->set('startBowlerId', $lockedB[0])
            ->call('confirmStartInnings')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        // Score 4 runs then lose 4 wickets -> All Out at 4 wickets (5 - 1)!
        $score->call('scoreBall', 4)
            ->call('openWicketModal')->set('newBatsmanMemberId', $lockedA[2])->call('confirmWicket')
            ->call('openWicketModal')->set('newBatsmanMemberId', $lockedA[3])->call('confirmWicket')
            ->call('openWicketModal')->set('newBatsmanMemberId', $lockedA[4])->call('confirmWicket')
            ->call('openWicketModal')->call('confirmWicket') // 4th wicket = All Out, no new batsman needed
            ->assertSet('match.status', LocalMatch::STATUS_INNINGS_BREAK);

        // 2nd innings chase with 0 wickets lost -> won by 4 wickets
        $score->call('openStartMatchModal')
            ->set('startStrikerId', $lockedB[0])
            ->set('startNonStrikerId', $lockedB[1])
            ->set('startBowlerId', $lockedA[0])
            ->call('confirmStartInnings')
            ->call('scoreBall', 6)
            ->assertSet('match.status', LocalMatch::STATUS_PENDING_CONFIRMATION)
            ->assertSee('Team Beta won by 4 wickets, 29 balls remaining');

        // Public scorecard shows Yet to bat for Team Beta (3 players who didn't bat)
        Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->assertSee('Yet to bat:')
            ->assertSee('Beta P3');
    }

    public function test_start_match_succeeds_when_challenge_squads_locked_even_if_pivot_locked_at_null_or_match_players_per_side_differs(): void
    {
        $s = $this->createChallengeAndMatch(5, 8, 8);

        $s['service']->lockFinalSquad($s['challenge'], $s['teamA'], $s['capA'], $s['aMembers']->take(5)->pluck('id')->all());
        $s['service']->lockFinalSquad($s['challenge'], $s['teamB'], $s['capB'], $s['bMembers']->take(5)->pluck('id')->all());

        // Simulate out-of-sync match players_per_side and null locked_at on squad pivot rows
        $s['match']->update(['players_per_side' => 7]);
        \App\Models\TeamChallengeSquad::where('team_challenge_id', $s['challenge']->id)
            ->update(['locked_at' => null]);

        Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->assertSee('Dashboard')
            ->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->assertSet('showStartModal', true);
    }
}
