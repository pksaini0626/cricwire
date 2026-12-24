<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchScore;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalMatchUpdate;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use App\Services\LocalMatchScorecardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchBallNoteAndUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function createMatchSetup(): array
    {
        $organiser = User::factory()->create(['name' => 'Organiser User']);
        $capA = User::factory()->create(['name' => 'Captain A']);
        $capB = User::factory()->create(['name' => 'Captain B']);
        $scorer = User::factory()->create(['name' => 'Vikash Scorer']);
        $thirdUser = User::factory()->create(['name' => 'Third User']);
        $benchUser = User::factory()->create(['name' => 'Bench Player']);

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

        $a1 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'user_id' => $capA->id, 'player_name' => 'Amit', 'is_verified' => true, 'status' => 'active']);
        $a2 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'player_name' => 'Rohit', 'status' => 'active']);
        $a3 = LocalTeamMember::create(['local_team_id' => $teamA->id, 'player_name' => 'Suresh', 'status' => 'active']);
        LocalTeamMember::create(['local_team_id' => $teamA->id, 'user_id' => $benchUser->id, 'player_name' => 'Bench Player', 'status' => 'active']);

        $b1 = LocalTeamMember::create(['local_team_id' => $teamB->id, 'user_id' => $capB->id, 'player_name' => 'Vikash', 'is_verified' => true, 'status' => 'active']);
        $b2 = LocalTeamMember::create(['local_team_id' => $teamB->id, 'player_name' => 'Karan', 'status' => 'active']);

        $match = LocalMatch::create([
            'source_type' => LocalMatch::SOURCE_CHALLENGE,
            'creator_id' => $organiser->id,
            'organizer_id' => $organiser->id,
            'public_id' => random_int(70000, 79999),
            'slug' => 'alpha-vs-beta-notes',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'team_a_captain_id' => $capA->id,
            'team_b_captain_id' => $capB->id,
            'overs' => 5,
            'max_overs' => 5,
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

        $score = Livewire::actingAs($scorer)
            ->test(LocalMatchScore::class, ['match' => $match])
            ->set('tossWinnerTeamId', $teamA->id)
            ->set('tossDecision', 'bat')
            ->call('saveToss')
            ->call('openStartMatchModal')
            ->set('startStrikerId', $a1->id)
            ->set('startNonStrikerId', $a2->id)
            ->set('startBowlerId', $b1->id)
            ->call('confirmStartInnings');

        return compact('organiser', 'capA', 'capB', 'scorer', 'thirdUser', 'benchUser', 'teamA', 'teamB', 'a1', 'a2', 'a3', 'b1', 'b2', 'match', 'score');
    }

    public function test_ball_note_lifecycle_chips_public_display_and_filters(): void
    {
        $s = $this->createMatchSetup();

        // 1. Score a 2-run ball: + Note appears, no popup opens automatically
        $s['score']->call('scoreBall', 2)
            ->assertSet('showBallNoteModal', false)
            ->assertSee('+ Note');

        $ball1 = LocalBall::where('local_match_id', $s['match']->id)->firstOrFail();

        // 2. Add note "Long on par misfield" and save it -> button becomes "Note added" and preview shows note
        $s['score']->call('openBallNoteModal', $ball1->id)
            ->assertSet('showBallNoteModal', true)
            ->set('noteText', 'Long on par misfield')
            ->call('saveBallNote')
            ->assertSet('showBallNoteModal', false)
            ->assertSee('Note added')
            ->assertSee('Long on par misfield');

        $this->assertSame('Long on par misfield', $ball1->fresh()->scorer_note);

        // 3. Public Live preview and Commentary tab show auto commentary + note, no Unverified text
        $show = Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('setTab', 'live')
            ->assertSee($ball1->commentary)
            ->assertSee('Long on par misfield')
            ->assertDontSee('Unverified')
            ->call('setTab', 'commentary')
            ->assertSee($ball1->commentary)
            ->assertSee('Long on par misfield')
            ->assertDontSee('Unverified');

        // 4. Boundary ball and wicket ball show outcome-specific Hinglish chips
        $s['score']->call('scoreBall', 4);
        $fourBall = LocalBall::where('local_match_id', $s['match']->id)->orderByDesc('id')->firstOrFail();
        $s['score']->call('openBallNoteModal', $fourBall->id)
            ->assertSet('noteQuickChips', [
                'Kya shot hai',
                'Misfield ho gaya',
                'Edge lag ke chauka',
                'Catch chhut gaya',
                'Player ko chot lagi',
                'Ball kho gayi',
            ])
            ->call('selectNoteChip', 'Kya shot hai')
            ->call('saveBallNote');

        $s['score']->call('openWicketModal')
            ->set('wicketType', 'Caught')
            ->set('newBatsmanMemberId', $s['a3']->id)
            ->call('confirmWicket');
        $wicketBall = LocalBall::where('local_match_id', $s['match']->id)->orderByDesc('id')->firstOrFail();
        $s['score']->call('openBallNoteModal', $wicketBall->id)
            ->assertSet('noteQuickChips', [
                'Kya catch hai',
                'Bowled kar diya',
                'Zor ki appeal',
                'Catch chhut gaya',
                'Player ko chot lagi',
                'Ball kho gayi',
            ])
            ->call('selectNoteChip', 'Kya catch hai')
            ->call('saveBallNote');

        // Wicket ball with note appears under Wickets filter
        $show->call('setTab', 'commentary')
            ->call('setCommentaryFilter', 'wickets')
            ->assertSee('Kya catch hai')
            ->assertDontSee('Long on par misfield');

        // 5. Edit then delete note -> public page updates both times
        $s['score']->call('openBallNoteModal', $ball1->id)
            ->set('noteText', 'Edited misfield note')
            ->call('saveBallNote');

        Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('setTab', 'commentary')
            ->assertSee('Edited misfield note');

        $s['score']->call('openBallNoteModal', $ball1->id)
            ->call('deleteBallNote');

        $this->assertNull($ball1->fresh()->scorer_note);
        Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('setTab', 'commentary')
            ->assertDontSee('Edited misfield note');
    }

    public function test_validation_permissions_undo_match_update_and_lock(): void
    {
        $s = $this->createMatchSetup();

        $s['score']->call('scoreBall', 1);
        $ball1 = LocalBall::where('local_match_id', $s['match']->id)->firstOrFail();

        // Reject >120 chars and banned word on server
        $s['score']->call('openBallNoteModal', $ball1->id)
            ->set('noteText', str_repeat('a', 121))
            ->call('saveBallNote')
            ->assertHasErrors(['noteText']);
        $this->assertNull($ball1->fresh()->scorer_note);

        $s['score']->call('openBallNoteModal', $ball1->id)
            ->set('noteText', 'What a shit drop')
            ->call('saveBallNote')
            ->assertHasErrors(['noteText']);
        $this->assertNull($ball1->fresh()->scorer_note);

        // Reject clickable link
        $s['score']->call('openBallNoteModal', $ball1->id)
            ->set('noteText', 'Watch at https://example.com')
            ->call('saveBallNote')
            ->assertHasErrors(['noteText']);

        // Organiser adds a note successfully via LocalMatchShow
        Livewire::actingAs($s['organiser'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('openBallNoteModal', $ball1->id)
            ->set('noteText', 'Organiser note here')
            ->call('saveBallNote');
        $this->assertSame('Organiser note here', $ball1->fresh()->scorer_note);

        // Third user, opponent captain, and bench player cannot add/edit/delete
        foreach ([$s['thirdUser'], $s['capB'], $s['benchUser']] as $unauthorized) {
            Livewire::actingAs($unauthorized)
                ->test(LocalMatchShow::class, ['id' => $s['match']->id])
                ->call('openBallNoteModal', $ball1->id)
                ->assertForbidden();

            Livewire::actingAs($unauthorized)
                ->test(LocalMatchShow::class, ['id' => $s['match']->id])
                ->call('deleteBallNote', $ball1->id)
                ->assertForbidden();
        }

        // Rain match update between two balls appears between those balls and does not change match status
        $scoreAfterAuth = Livewire::actingAs($s['scorer'])
            ->test(LocalMatchScore::class, ['match' => $s['match']->fresh()]);
        $scoreAfterAuth->call('openMatchUpdateModal')
            ->set('matchUpdateType', 'rain_delay')
            ->set('matchUpdateMessage', 'Covers coming on')
            ->call('saveMatchUpdate');

        $this->assertSame(LocalMatch::STATUS_LIVE, $s['match']->fresh()->status);

        $scoreAfterAuth->call('scoreBall', 2);
        $ball2 = LocalBall::where('local_match_id', $s['match']->id)->orderByDesc('id')->firstOrFail();

        $update = LocalMatchUpdate::where('local_match_id', $s['match']->id)->firstOrFail();
        $this->assertSame($ball1->id, $update->after_ball_id);

        $show = Livewire::test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('setTab', 'commentary');
        $timeline = $show->viewData('filteredTimeline');
        $this->assertCount(3, $timeline);
        $this->assertSame('ball', $timeline[0]['kind']);
        $this->assertSame($ball2->id, $timeline[0]['item']->id);
        $this->assertSame('update', $timeline[1]['kind']);
        $this->assertSame($update->id, $timeline[1]['item']->id);
        $this->assertSame('ball', $timeline[2]['kind']);
        $this->assertSame($ball1->id, $timeline[2]['item']->id);

        // Undo a ball that has a note -> ball and note both disappear and score state is correct
        $scoreAfterAuth->call('openBallNoteModal', $ball2->id)
            ->set('noteText', 'Note on ball 2')
            ->call('saveBallNote');
        $scoreAfterAuth->call('openUndoModal')
            ->call('confirmUndoLastBall');

        $this->assertNull(LocalBall::find($ball2->id));
        $inning = LocalInning::where('local_match_id', $s['match']->id)->firstOrFail();
        $this->assertSame(1, (int) $inning->total_runs);
        $this->assertSame(1, (int) $inning->legal_balls);
        $this->assertTrue(LocalMatchEdit::where('local_match_id', $s['match']->id)->exists());

        // Confirm final result -> note and match update editing locks
        $matchFresh = $s['match']->fresh();
        $matchFresh->update([
            'status' => LocalMatch::STATUS_PENDING_CONFIRMATION,
            'winner_team_id' => $s['teamA']->id,
            'result_text' => 'Alpha XI won',
        ]);
        $scorecardService = app(LocalMatchScorecardService::class);
        $scorecardService->confirmByCaptain($matchFresh, $s['capA']);
        $scorecardService->confirmByCaptain($matchFresh->fresh(), $s['capB']);

        $this->assertSame(LocalMatch::STATUS_COMPLETED, $matchFresh->fresh()->status);

        Livewire::actingAs($s['organiser'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('openBallNoteModal', $ball1->id)
            ->assertSet('showBallNoteModal', false);

        Livewire::actingAs($s['organiser'])
            ->test(LocalMatchShow::class, ['id' => $s['match']->id])
            ->call('openMatchUpdateModal')
            ->assertSet('showMatchUpdateModal', false);
    }
}
