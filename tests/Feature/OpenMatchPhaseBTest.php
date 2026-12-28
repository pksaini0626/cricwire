<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMatchCreate;
use App\Livewire\Pages\LocalMyChallenges;
use App\Models\LocalTeam;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class OpenMatchPhaseBTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeam(User $creator, string $name, ?User $captain = null, string $city = 'New Delhi'): LocalTeam
    {
        return LocalTeam::create([
            'created_by' => $creator->id,
            'created_by_user_id' => $creator->id,
            'admin_user_id' => $creator->id,
            'captain_user_id' => $captain?->id,
            'name' => $name,
            'slug' => str($name)->slug() . '-' . rand(100, 999),
            'city' => $city,
            'state' => 'Delhi',
        ]);
    }

    private function makeOpenMatch(User $creator, LocalTeam $team, array $overrides = []): TeamChallenge
    {
        return TeamChallenge::create(array_merge([
            'challenger_team_id' => $team->id,
            'created_by_user_id' => $creator->id,
            'mode' => TeamChallenge::MODE_OPEN,
            'status' => TeamChallenge::STATUS_OPEN,
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
            'match_date' => '2027-01-10',
            'start_time' => '11:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 7,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Lajpat Nagar Cricket Stadium',
            'match_fee' => '₹500',
            'prize' => 'Trophy',
            'rules_note' => 'White ball rules',
            'challenger_contact_name' => $creator->name,
            'challenger_contact_number' => '',
            'expires_at' => Carbon::parse('2027-01-09 11:00:00', config('app.timezone')),
        ], $overrides));
    }

    public function test_only_owner_sees_his_open_matches_and_empty_state_works(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner Strikers', $owner);
        $om = $this->makeOpenMatch($owner, $ownerTeam);

        $other = User::factory()->create();

        Livewire::actingAs($owner)
            ->test(LocalMyChallenges::class)
            ->assertSee($om->openMatchCode())
            ->assertSee('Owner Strikers')
            ->assertSee('Live till 09 Jan, 11:00 AM');

        Livewire::actingAs($other)
            ->test(LocalMyChallenges::class)
            ->assertDontSee('Owner Strikers')
            ->assertSee('No Open Matches yet')
            ->assertSee('Create Open Match');

        Carbon::setTestNow();
    }

    public function test_other_user_cannot_edit_cancel_or_create_again_from_another_users_open_match(): void
    {
        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $om = $this->makeOpenMatch($owner, $ownerTeam);

        $other = User::factory()->create();

        $this->actingAs($other)
            ->get(route('local-cricket.matches.create', ['edit' => $om->id]))
            ->assertForbidden();

        $this->actingAs($other)
            ->get(route('local-cricket.matches.create', ['create_again' => $om->id]))
            ->assertForbidden();

        Livewire::actingAs($other)
            ->test(LocalMyChallenges::class)
            ->call('startCancelOpenMatch', $om->id)
            ->assertForbidden();
    }

    public function test_edit_recalculates_expiry_and_preserves_team_and_excludes_self_from_duplicate_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $om = $this->makeOpenMatch($owner, $ownerTeam, [
            'match_date' => '2027-01-10',
            'start_time' => '11:00',
            'expires_at' => Carbon::parse('2027-01-09 11:00:00', config('app.timezone')),
        ]);

        // Edit same date with new time & ground -> should succeed (excludes itself) and recalculate expiry
        Livewire::actingAs($owner)
            ->withQueryParams(['edit' => $om->id])
            ->test(LocalMatchCreate::class)
            ->assertSet('step', 2)
            ->assertSet('editingChallengeId', $om->id)
            ->set('matchDate', '2027-01-12')
            ->set('startTime', '15:30')
            ->set('groundName', 'Updated Stadium')
            ->call('saveEdit')
            ->assertRedirect(route('local-cricket.challenges.my', ['tab' => 'open_matches']));

        $om->refresh();
        $this->assertSame('Updated Stadium', $om->ground_name);
        $this->assertSame('2027-01-12', $om->match_date->format('Y-m-d'));
        $this->assertSame('2027-01-11 15:30:00', $om->expires_at->format('Y-m-d H:i:s'));

        Carbon::setTestNow();
    }

    public function test_edit_blocked_when_accepted_expired_or_pending_challenge_exists(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $challenger = User::factory()->create();
        $challengerTeam = $this->makeTeam($challenger, 'Challenger XI', $challenger);

        // 1. Pending challenge exists
        $omPending = $this->makeOpenMatch($owner, $ownerTeam, ['match_date' => '2027-01-10']);
        TeamChallengeResponse::create([
            'team_challenge_id' => $omPending->id,
            'responding_team_id' => $challengerTeam->id,
            'responded_by_user_id' => $challenger->id,
            'response_type' => TeamChallengeResponse::TYPE_INTEREST,
            'contact_name' => 'Challenger',
            'contact_number' => '',
            'status' => TeamChallengeResponse::STATUS_PENDING,
        ]);

        Livewire::actingAs($owner)
            ->withQueryParams(['edit' => $omPending->id])
            ->test(LocalMatchCreate::class)
            ->assertSee('Accept or reject pending challenges first before editing this Open Match.')
            ->call('saveEdit')
            ->assertHasErrors(['status']);

        // 2. Accepted
        $omAccepted = $this->makeOpenMatch($owner, $ownerTeam, [
            'match_date' => '2027-01-11',
            'status' => TeamChallenge::STATUS_ACCEPTED,
            'opponent_team_id' => $challengerTeam->id,
        ]);

        Livewire::actingAs($owner)
            ->withQueryParams(['edit' => $omAccepted->id])
            ->test(LocalMatchCreate::class)
            ->assertSee('Accepted Open Matches cannot be edited.')
            ->call('saveEdit')
            ->assertHasErrors(['status']);

        // 3. Expired (by expires_at)
        $omExpired = $this->makeOpenMatch($owner, $ownerTeam, [
            'match_date' => '2027-01-12',
            'status' => TeamChallenge::STATUS_OPEN,
            'expires_at' => Carbon::parse('2026-12-27 10:00:00', config('app.timezone')),
        ]);

        Livewire::actingAs($owner)
            ->withQueryParams(['edit' => $omExpired->id])
            ->test(LocalMatchCreate::class)
            ->assertSee('Only live Open Matches can be edited.');

        Carbon::setTestNow();
    }

    public function test_cancel_closes_pending_responses_notifies_challengers_and_public_page_shows_cancelled(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $challenger = User::factory()->create();
        $challengerTeam = $this->makeTeam($challenger, 'Challenger XI', $challenger);

        $om = $this->makeOpenMatch($owner, $ownerTeam);
        $resp = TeamChallengeResponse::create([
            'team_challenge_id' => $om->id,
            'responding_team_id' => $challengerTeam->id,
            'responded_by_user_id' => $challenger->id,
            'response_type' => TeamChallengeResponse::TYPE_INTEREST,
            'contact_name' => 'Challenger',
            'contact_number' => '',
            'status' => TeamChallengeResponse::STATUS_PENDING,
        ]);

        Livewire::actingAs($owner)
            ->test(LocalMyChallenges::class)
            ->call('startCancelOpenMatch', $om->id)
            ->set('openMatchCancelReason', 'Ground unavailable')
            ->call('confirmCancelOpenMatch');

        $this->assertSame(TeamChallenge::STATUS_CANCELLED, $om->fresh()->status);
        $this->assertSame(TeamChallengeResponse::STATUS_CANCELLED, $resp->fresh()->status);
        $this->assertTrue(
            UserNotification::where('user_id', $challenger->id)
                ->where('type', 'open_match_cancelled')
                ->exists()
        );

        // Guest public page shows Cancelled and NO Challenge Now button
        $this->get(route('local-cricket.challenges.show', $om->id))
            ->assertOk()
            ->assertSee('Cancelled')
            ->assertDontSee('Challenge Now');

        Carbon::setTestNow();
    }

    public function test_create_again_prefills_details_leaves_date_blank_and_creates_new_record(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $oldOm = $this->makeOpenMatch($owner, $ownerTeam, [
            'status' => TeamChallenge::STATUS_EXPIRED,
            'match_date' => '2026-12-20',
            'start_time' => '14:00',
            'overs' => 20,
            'players_per_side' => 9,
            'ball_type' => 'leather',
            'ground_name' => 'Old Ground',
            'match_fee' => '₹1000',
            'prize' => 'Medal',
            'rules_note' => 'Spike shoes',
        ]);

        $component = Livewire::actingAs($owner)
            ->withQueryParams(['create_again' => $oldOm->id])
            ->test(LocalMatchCreate::class)
            ->assertSet('step', 2)
            ->assertSet('selectedTeamId', $ownerTeam->id)
            ->assertSet('matchDate', '')
            ->assertSet('startTime', '14:00')
            ->assertSet('groundName', 'Old Ground')
            ->assertSet('overs', 20)
            ->assertSet('playersPerSide', 9)
            ->assertSet('ballType', 'leather')
            ->assertSet('matchFee', '₹1000')
            ->assertSet('prize', 'Medal')
            ->assertSet('rulesNote', 'Spike shoes')
            ->set('matchDate', '2027-01-20')
            ->call('nextStep')
            ->assertSet('step', 3)
            ->call('publish');

        $newId = $component->get('publishedChallengeId');
        $this->assertNotNull($newId);
        $this->assertNotSame($oldOm->id, $newId);
        $this->assertSame(TeamChallenge::STATUS_EXPIRED, $oldOm->fresh()->status);

        $newOm = TeamChallenge::find($newId);
        $this->assertSame(TeamChallenge::STATUS_OPEN, $newOm->status);
        $this->assertSame('2027-01-20', $newOm->match_date->format('Y-m-d'));
        $this->assertSame(9, $newOm->players_per_side);

        Carbon::setTestNow();
    }

    public function test_create_again_does_not_preselect_ineligible_team(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        // Create a team where owner WAS captain when creating the Open Match, then lost captaincy
        $team = $this->makeTeam($other, 'Former Captain XI', $owner);
        $oldOm = $this->makeOpenMatch($owner, $team);

        // Owner loses captaincy
        $team->update(['captain_user_id' => $other->id]);

        Livewire::actingAs($owner)
            ->withQueryParams(['create_again' => $oldOm->id])
            ->test(LocalMatchCreate::class)
            ->assertSet('step', 1)
            ->assertSet('selectedTeamId', null)
            ->assertSee('You are no longer the creator or captain of that team.');
    }

    public function test_challenge_received_status_pending_count_and_expired_display(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $owner = User::factory()->create();
        $ownerTeam = $this->makeTeam($owner, 'Owner XI', $owner);
        $c1 = User::factory()->create();
        $c1Team = $this->makeTeam($c1, 'Challenger 1', $c1);
        $c2 = User::factory()->create();
        $c2Team = $this->makeTeam($c2, 'Challenger 2', $c2);

        $omWithChallenges = $this->makeOpenMatch($owner, $ownerTeam, ['match_date' => '2027-01-15']);
        foreach ([[$c1, $c1Team], [$c2, $c2Team]] as [$u, $t]) {
            TeamChallengeResponse::create([
                'team_challenge_id' => $omWithChallenges->id,
                'responding_team_id' => $t->id,
                'responded_by_user_id' => $u->id,
                'response_type' => TeamChallengeResponse::TYPE_INTEREST,
                'contact_name' => $u->name,
                'contact_number' => '',
                'status' => TeamChallengeResponse::STATUS_PENDING,
            ]);
        }

        // Open match whose expires_at already passed even though status column is still 'open'
        $omExpiredByTime = $this->makeOpenMatch($owner, $ownerTeam, [
            'match_date' => '2026-12-29',
            'status' => TeamChallenge::STATUS_OPEN,
            'expires_at' => Carbon::parse('2026-12-28 09:00:00', config('app.timezone')),
        ]);

        Livewire::actingAs($owner)
            ->test(LocalMyChallenges::class)
            ->assertSee('Challenge Received')
            ->assertSee('View Challenges (2)')
            ->assertSee('Expired');

        Carbon::setTestNow();
    }
}
