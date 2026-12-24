<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchPhase2UndoTest extends TestCase
{
    use RefreshDatabase;

    private function createLiveMatchSetup(int $overs = 2): array
    {
        $capA = User::factory()->create();
        $capB = User::factory()->create();
        $scorer = User::factory()->create();
        $otherUser = User::factory()->create();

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

        $a1 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'user_id' => $capA->id, 'player_name' => 'A1', 'is_verified' => true, 'status' => 'active']);
        $a2 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'player_name' => 'A2', 'status' => 'active']);
        $a3 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'player_name' => 'A3', 'status' => 'active']);

        $b1 = LocalTeamMember::create(['local_team_id' => $teamB->id, 'user_id' => $capB->id, 'player_name' => 'B1', 'is_verified' => true, 'status' => 'active']);
        $b2 = LocalTeamMember::create(['local_team_id' => $teamB->id, 'player_name' => 'B2', 'status' => 'active']);

        $match = LocalMatch::create([
            'public_id' => random_int(55000, 59999),
            'slug' => 'alpha-vs-beta',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'overs' => $overs,
            'max_overs' => $overs,
            'players_per_side' => 11,
            'status' => LocalMatch::STATUS_SCHEDULED,
            'toss_status' => LocalMatch::TOSS_PENDING,
        ]);

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $scorer->id,
            'scorer_role' => LocalMatchScorer::ROLE_PRIMARY,
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return compact('capA', 'capB', 'scorer', 'otherUser', 'teamA', 'teamB', 'a1', 'a2', 'a3', 'b1', 'b2', 'match');
    }

    public function test_undo_4_wide_wicket_one_by_one_with_modal_and_audit(): void
    {
        $s = $this->createLiveMatchSetup(5);

        $score = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $s['a1']->id)
            ->set('startNonStrikerId', $s['a2']->id)
            ->set('startBowlerId', $s['b1']->id)
            ->call('confirmStartInnings');

        // 1) Score 4
        $score->call('scoreBall', 4);
        // 2) Score Wide
        $score->call('openExtrasModal', 'wide')
            ->set('extraAdditionalRuns', 0)
            ->call('confirmExtras');
        // 3) Score Wicket (A1 out, A3 comes in)
        $score->call('openWicketModal')
            ->set('wicketType', 'Bowled')
            ->set('newBatsmanMemberId', $s['a3']->id)
            ->call('confirmWicket');

        $inning = LocalInning::where('local_match_id', $s['match']->id)->first();
        $this->assertSame(5, (int) $inning->total_runs);
        $this->assertSame(1, (int) $inning->wickets);
        $this->assertSame(2, (int) $inning->legal_balls);
        $score->assertSet('strikerMemberId', $s['a3']->id);

        // Undo #1 (Wicket) via confirmation modal
        $score->call('openUndoModal')
            ->assertSet('showUndoModal', true)
            ->call('confirmUndoLastBall')
            ->assertSet('showUndoModal', false)
            ->assertSet('strikerMemberId', $s['a1']->id)
            ->assertSet('bowlerMemberId', $s['b1']->id);

        $inning->refresh();
        $this->assertSame(5, (int) $inning->total_runs);
        $this->assertSame(0, (int) $inning->wickets);
        $this->assertSame(1, (int) $inning->legal_balls);

        // Undo #2 (Wide)
        $score->call('openUndoModal')->call('confirmUndoLastBall');
        $inning->refresh();
        $this->assertSame(4, (int) $inning->total_runs);
        $this->assertSame(0, (int) $inning->wickets);
        $this->assertSame(1, (int) $inning->legal_balls);

        // Undo #3 (4 runs)
        $score->call('openUndoModal')->call('confirmUndoLastBall');
        $inning->refresh();
        $this->assertSame(0, (int) $inning->total_runs);
        $this->assertSame(0, (int) $inning->wickets);
        $this->assertSame(0, (int) $inning->legal_balls);
        $score->assertSet('strikerMemberId', $s['a1']->id)
            ->assertSet('bowlerMemberId', $s['b1']->id);

        $this->assertSame(3, LocalMatchEdit::where('local_match_id', $s['match']->id)->count());
    }

    public function test_undo_last_ball_of_first_innings_reopens_from_innings_break_and_undo_winning_run_reopens_match(): void
    {
        $s = $this->createLiveMatchSetup(1);

        $score = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']])
            ->set('tossWinnerTeamId', $s['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $s['a1']->id)
            ->set('startNonStrikerId', $s['a2']->id)
            ->set('startBowlerId', $s['b1']->id)
            ->call('confirmStartInnings');

        for ($i = 0; $i < 6; $i++) {
            $score->call('scoreBall', 1);
        }
        $score->assertSet('match.status', LocalMatch::STATUS_INNINGS_BREAK);

        // Undo last ball of 1st innings before 2nd innings starts -> back to live!
        $score->call('openUndoModal')
            ->call('confirmUndoLastBall')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        $firstInning = LocalInning::where('local_match_id', $s['match']->id)->where('innings_number', 1)->first();
        $this->assertSame(5, (int) $firstInning->total_runs);
        $this->assertSame(5, (int) $firstInning->legal_balls);
        $this->assertSame('live', $firstInning->status);

        // Finish 1st innings again
        $score->call('scoreBall', 1)->assertSet('match.status', LocalMatch::STATUS_INNINGS_BREAK);

        // Start 2nd innings
        $score->call('openStartMatchModal')
            ->set('startStrikerId', $s['b1']->id)
            ->set('startNonStrikerId', $s['b2']->id)
            ->set('startBowlerId', $s['a1']->id)
            ->call('confirmStartInnings')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        // In 2nd innings with 0 balls bowled, undo cannot touch 1st innings
        $score->call('openUndoModal')
            ->assertSet('showUndoModal', false);
        $this->assertSame(6, (int) $firstInning->fresh()->total_runs);

        // Score winning 6 + 1 -> wait: 6 ties, so score 6 then 1 -> match finishes in pending_confirmation on 7
        $score->call('scoreBall', 6)->call('scoreBall', 1)
            ->assertSet('match.status', LocalMatch::STATUS_PENDING_CONFIRMATION);

        $this->assertNotNull($s['match']->fresh()->result_text);

        // Undo the winning run -> match reopens to live and result is cleared!
        $score->call('openUndoModal')
            ->assertSet('showUndoModal', true)
            ->call('confirmUndoLastBall')
            ->assertSet('match.status', LocalMatch::STATUS_LIVE);

        $this->assertDatabaseHas('local_matches', [
            'id' => $s['match']->id,
            'status' => LocalMatch::STATUS_LIVE,
            'winner_team_id' => null,
            'margin_type' => null,
            'margin_value' => null,
            'balls_remaining' => null,
            'result_text' => null,
        ]);
    }
}
