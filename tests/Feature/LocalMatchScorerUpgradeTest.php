<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Livewire\Pages\LocalTeamShow;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchScorerUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private function createMatchSetup(): array
    {
        $captainA = User::factory()->create();
        $captainB = User::factory()->create();
        $scorer = User::factory()->create();

        $teamA = LocalTeam::create([
            'name' => 'Alpha XI',
            'slug' => 'alpha-xi',
            'short_name' => 'ALP',
            'city' => 'Mumbai',
            'captain_user_id' => $captainA->id,
        ]);

        $teamB = LocalTeam::create([
            'name' => 'Beta XI',
            'slug' => 'beta-xi',
            'short_name' => 'BET',
            'city' => 'Pune',
            'captain_user_id' => $captainB->id,
        ]);

        $a1 = LocalTeamMember::create([
            'local_team_id' => $teamA->id,
            'user_id' => $captainA->id,
            'player_name' => 'Rahul Sharma',
            'is_verified' => true,
            'status' => 'active',
        ]);

        $a2 = LocalTeamMember::create([
            'local_team_id' => $teamA->id,
            'user_id' => null,
            'player_name' => 'Arjun',
            'is_verified' => false,
            'status' => 'active',
        ]);

        $b1 = LocalTeamMember::create([
            'local_team_id' => $teamB->id,
            'user_id' => $captainB->id,
            'player_name' => 'Vikram',
            'is_verified' => true,
            'status' => 'active',
        ]);

        $b2 = LocalTeamMember::create([
            'local_team_id' => $teamB->id,
            'user_id' => null,
            'player_name' => 'Rohan',
            'is_verified' => false,
            'status' => 'active',
        ]);

        $match = LocalMatch::create([
            'public_match_id' => '54199',
            'slug' => 'alpha-vs-beta',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'overs' => 1,
            'max_overs' => 1,
            'players_per_side' => 11,
            'status' => 'scheduled',
            'toss_status' => 'pending',
        ]);

        LocalMatchScorer::create([
            'local_match_id' => $match->id,
            'user_id' => $scorer->id,
            'scorer_role' => 'primary',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);

        return compact('captainA', 'captainB', 'scorer', 'teamA', 'teamB', 'a1', 'a2', 'b1', 'b2', 'match');
    }

    public function test_unverified_player_cannot_be_assigned_as_captain_or_vice_captain(): void
    {
        $setup = $this->createMatchSetup();

        Livewire::actingAs($setup['captainA'])
            ->test(LocalTeamShow::class, ['slug' => $setup['teamA']->slug])
            ->call('makeViceCaptain', $setup['a2']->id)
            ->call('transferCaptain', $setup['a2']->id);

        $setup['teamA']->refresh();
        $this->assertNull($setup['teamA']->vice_captain_user_id);
        $this->assertEquals($setup['captainA']->id, $setup['teamA']->captain_user_id);
    }

    public function test_toss_and_undo_toss_flow(): void
    {
        $setup = $this->createMatchSetup();

        Livewire::actingAs($setup['scorer'])
            ->test(LocalMatchScore::class, ['match' => $setup['match']])
            ->set('tossWinnerTeamId', $setup['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->assertSet('match.toss_status', 'completed')
            ->call('undoToss')
            ->assertSet('match.toss_status', 'pending');
    }

    public function test_start_match_run_out_with_runs_and_second_innings_target(): void
    {
        $setup = $this->createMatchSetup();

        $component = Livewire::actingAs($setup['scorer'])
            ->test(LocalMatchScore::class, ['match' => $setup['match']])
            ->set('tossWinnerTeamId', $setup['teamA']->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $setup['a1']->id)
            ->set('startNonStrikerId', $setup['a2']->id)
            ->set('startBowlerId', $setup['b1']->id)
            ->call('confirmStartInnings')
            ->assertSet('match.status', 'live');

        // Score 4 runs + Run Out with 1 run completed
        $component->call('scoreBall', 4)
            ->call('openWicketModal')
            ->set('wicketType', 'Run Out')
            ->set('outPlayer', 'striker')
            ->set('runOutRuns', 1)
            ->call('confirmWicket');

        $this->assertDatabaseHas('local_innings', [
            'local_match_id' => $setup['match']->id,
            'innings_number' => 1,
            'total_runs' => 5,
            'wickets' => 1,
            'legal_balls' => 2,
        ]);

        // Finish 1st innings (4 more legal balls in 1-over match)
        $component->call('scoreBall', 0)
            ->call('scoreBall', 0)
            ->call('scoreBall', 0)
            ->call('scoreBall', 0)
            ->assertSet('match.status', 'innings_break');

        // Start 2nd innings and chase target (6 runs)
        $component->call('openStartMatchModal')
            ->set('startStrikerId', $setup['b1']->id)
            ->set('startNonStrikerId', $setup['b2']->id)
            ->set('startBowlerId', $setup['a1']->id)
            ->call('confirmStartInnings')
            ->assertSet('match.status', 'live')
            ->call('scoreBall', 6)
            ->assertSet('match.status', 'completed');
    }
}
