<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalChallengeShow;
use App\Livewire\Pages\LocalMatchCreate;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class OpenMatchFlowTest extends TestCase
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

    public function test_team_selection_rules_created_first_then_captain_no_duplicates_no_member_only(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        // Team where user is only a member
        $memberTeam = $this->makeTeam($other, 'Member Only XI', $other);
        LocalTeamMember::create([
            'local_team_id' => $memberTeam->id,
            'user_id' => $user->id,
            'player_name' => $user->name,
            'role_in_team' => 'player',
            'status' => 'active',
        ]);

        // Team where user is captain (created by someone else)
        $captainTeam = $this->makeTeam($other, 'Captain Only XI', $user);

        // Team where user is BOTH creator and captain (must appear only once, in created group)
        $bothTeam = $this->makeTeam($user, 'Both Creator And Captain XI', $user);

        // Team where user is creator only
        $createdTeam = $this->makeTeam($user, 'Created Only XI', $other);

        $eligible = TeamChallenge::eligibleTeamsForUser($user);

        $this->assertCount(3, $eligible);
        $this->assertFalse($eligible->contains('id', $memberTeam->id));

        // Created teams come before captain-only team
        $ids = $eligible->pluck('id')->all();
        $this->assertSame($captainTeam->id, $ids[2]);
        $this->assertContains($bothTeam->id, [$ids[0], $ids[1]]);
        $this->assertContains($createdTeam->id, [$ids[0], $ids[1]]);
    }

    public function test_no_team_empty_state_is_shown_when_user_has_no_eligible_teams(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $memberTeam = $this->makeTeam($other, 'Member XI', $other);
        LocalTeamMember::create([
            'local_team_id' => $memberTeam->id,
            'user_id' => $user->id,
            'player_name' => $user->name,
            'role_in_team' => 'player',
            'status' => 'active',
        ]);

        Livewire::actingAs($user)
            ->test(LocalMatchCreate::class)
            ->assertSee("You don't have any team", false)
            ->assertSee('Create a team for free')
            ->assertDontSee('Select Your Team');
    }

    public function test_open_match_create_flow_and_24h_expiry_and_preserves_players_per_side(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $amit = User::factory()->create(['name' => 'Amit']);
        $team = $this->makeTeam($amit, 'Delhi Strikers', $amit, 'New Delhi');

        $component = Livewire::actingAs($amit)
            ->test(LocalMatchCreate::class)
            ->assertSet('step', 1)
            ->assertSet('selectedTeamId', $team->id)
            ->call('nextStep')
            ->assertSet('step', 2)
            ->set('matchDate', '2027-01-01')
            ->set('startTime', '11:00')
            ->set('targetState', 'Delhi')
            ->set('targetDistrict', 'New Delhi')
            ->set('groundName', 'Lajpat Nagar Cricket Stadium')
            ->set('ballType', 'tennis')
            ->set('overs', 15)
            ->set('playersPerSide', 7)
            ->set('matchFee', '₹500 per team')
            ->set('prize', 'Winner Trophy')
            ->set('rulesNote', 'Reporting 10:30 AM')
            ->call('nextStep')
            ->assertSet('step', 3)
            ->call('publish');

        $challenge = TeamChallenge::first();
        $this->assertNotNull($challenge);
        $this->assertSame(TeamChallenge::MODE_OPEN, $challenge->mode);
        $this->assertSame(TeamChallenge::STATUS_OPEN, $challenge->status);
        $this->assertSame(7, $challenge->players_per_side);
        $this->assertSame(15, $challenge->overs);
        $this->assertSame('tennis', $challenge->ball_type);
        $this->assertSame('₹500 per team', $challenge->match_fee);
        $this->assertSame('Winner Trophy', $challenge->prize);
        $this->assertSame('2026-12-31 11:00:00', $challenge->expires_at->format('Y-m-d H:i:s'));

        $component->assertSet('publishedChallengeId', $challenge->id)
            ->assertSee('Your Open Match is Live!')
            ->assertSee('OM-' . $challenge->id);

        Carbon::setTestNow();
    }

    public function test_spam_rules_max_3_live_and_duplicate_date_and_own_and_duplicate_challenge(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $host = User::factory()->create();
        $hostTeam = $this->makeTeam($host, 'Host XI', $host);

        $challenger = User::factory()->create();
        $challengerTeam = $this->makeTeam($challenger, 'Challenger XI', $challenger);

        $service = app(\App\Services\TeamChallengeService::class);

        // Create 3 Open Matches on different dates
        $c1 = $service->createChallenge($host, $hostTeam, [
            'mode' => TeamChallenge::MODE_OPEN,
            'match_date' => '2027-01-05',
            'start_time' => '10:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 11,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Ground 1',
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
        ]);

        $service->createChallenge($host, $hostTeam, [
            'mode' => TeamChallenge::MODE_OPEN,
            'match_date' => '2027-01-06',
            'start_time' => '10:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 11,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Ground 1',
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
        ]);

        // Duplicate date blocked
        try {
            $service->createChallenge($host, $hostTeam, [
                'mode' => TeamChallenge::MODE_OPEN,
                'match_date' => '2027-01-06',
                'start_time' => '14:00',
                'match_type' => 'limited_overs',
                'overs' => 15,
                'players_per_side' => 11,
                'ball_type' => 'tennis',
                'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
                'ground_name' => 'Ground 1',
                'target_state' => 'Delhi',
                'target_district' => 'New Delhi',
            ]);
            $this->fail('Expected duplicate date Open Match to be blocked.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('match_date', $e->errors());
        }

        // 3rd Open Match succeeds
        $service->createChallenge($host, $hostTeam, [
            'mode' => TeamChallenge::MODE_OPEN,
            'match_date' => '2027-01-07',
            'start_time' => '10:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 11,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Ground 1',
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
        ]);

        // 4th Open Match blocked
        try {
            $service->createChallenge($host, $hostTeam, [
                'mode' => TeamChallenge::MODE_OPEN,
                'match_date' => '2027-01-08',
                'start_time' => '10:00',
                'match_type' => 'limited_overs',
                'overs' => 15,
                'players_per_side' => 11,
                'ball_type' => 'tennis',
                'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
                'ground_name' => 'Ground 1',
                'target_state' => 'Delhi',
                'target_district' => 'New Delhi',
            ]);
            $this->fail('Expected 4th live Open Match to be blocked.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('challenger_team_id', $e->errors());
        }

        // Host cannot challenge own Open Match
        try {
            $service->submitOpenInterest($c1, $hostTeam, $host, [], $host->name, '');
            $this->fail('Expected own Open Match challenge to be blocked.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('team', $e->errors());
        }

        // Challenger sends challenge
        $service->submitOpenInterest($c1, $challengerTeam, $challenger, [], $challenger->name, '');

        // Duplicate challenge from same team blocked
        try {
            $service->submitOpenInterest($c1, $challengerTeam, $challenger, [], $challenger->name, '');
            $this->fail('Expected duplicate challenge from same team to be blocked.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('team', $e->errors());
        }

        Carbon::setTestNow();
    }

    public function test_guest_public_page_and_return_flow_and_accept_creates_local_match(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $amit = User::factory()->create(['name' => 'Amit']);
        $amitTeam = $this->makeTeam($amit, 'Delhi Strikers', $amit, 'New Delhi');

        $challenge = TeamChallenge::create([
            'challenger_team_id' => $amitTeam->id,
            'created_by_user_id' => $amit->id,
            'mode' => TeamChallenge::MODE_OPEN,
            'status' => TeamChallenge::STATUS_OPEN,
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
            'match_date' => '2027-01-01',
            'start_time' => '11:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 7,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Lajpat Nagar Cricket Stadium',
            'match_fee' => null,
            'prize' => null,
            'challenger_contact_name' => 'Amit',
            'challenger_contact_number' => '',
            'expires_at' => Carbon::parse('2026-12-31 11:00:00', config('app.timezone')),
        ]);

        // Guest can open public page and does NOT see empty Match Fees / Prize labels
        $this->get(route('local-cricket.challenges.show', $challenge->id))
            ->assertOk()
            ->assertSee('Delhi Strikers')
            ->assertSee('Lajpat Nagar Cricket Stadium')
            ->assertSee('7 Players')
            ->assertSee('Challenge Now')
            ->assertDontSee('Match Fees')
            ->assertDontSee('Prize');

        // Guest clicking Challenge Now saves return URL and redirects to login
        Livewire::test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->call('challengeAsGuest')
            ->assertRedirect();

        $this->assertSame(
            route('local-cricket.challenges.show', $challenge->id, false),
            session('local_cricket_intended_url')
        );

        // Friend logs in, creates team, challenges
        $friend = User::factory()->create(['name' => 'Rohit']);
        $friendTeam = $this->makeTeam($friend, 'Noida Warriors', $friend, 'Noida');

        Livewire::actingAs($friend)
            ->test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->set('interestTeamId', $friendTeam->id)
            ->call('submitInterest');

        $interest = TeamChallengeResponse::where('team_challenge_id', $challenge->id)->first();
        $this->assertNotNull($interest);

        // Amit accepts opponent -> creates LocalMatch with 7 players_per_side and notifies both captains
        Livewire::actingAs($amit)
            ->test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->call('selectInterest', $interest->id);

        $challenge->refresh();
        $this->assertSame(TeamChallenge::STATUS_ACCEPTED, $challenge->status);
        $this->assertSame($friendTeam->id, $challenge->opponent_team_id);

        $localMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->first();
        $this->assertNotNull($localMatch);
        $this->assertSame(7, $localMatch->players_per_side);
        $this->assertSame(15, $localMatch->overs);
        $this->assertSame($amitTeam->id, $localMatch->team_a_id);
        $this->assertSame($friendTeam->id, $localMatch->team_b_id);

        $amitNotif = UserNotification::where('user_id', $amit->id)->where('type', 'challenge_accepted')->first();
        $friendNotif = UserNotification::where('user_id', $friend->id)->where('type', 'challenge_accepted')->first();
        $this->assertNotNull($amitNotif);
        $this->assertNotNull($friendNotif);
        $this->assertSame($localMatch->canonicalUrl(), $amitNotif->action_url);
        $this->assertSame($localMatch->canonicalUrl(), $friendNotif->action_url);

        Carbon::setTestNow();
    }

    public function test_guest_cannot_call_submit_accept_or_reject_livewire_actions(): void
    {
        $host = User::factory()->create();
        $hostTeam = $this->makeTeam($host, 'Host XI', $host);
        $other = User::factory()->create();
        $otherTeam = $this->makeTeam($other, 'Other XI', $other);

        $challenge = TeamChallenge::create([
            'challenger_team_id' => $hostTeam->id,
            'created_by_user_id' => $host->id,
            'mode' => TeamChallenge::MODE_OPEN,
            'status' => TeamChallenge::STATUS_OPEN,
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
            'match_date' => '2027-01-10',
            'start_time' => '10:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 11,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Test Ground',
            'challenger_contact_name' => 'Host',
            'challenger_contact_number' => '',
            'expires_at' => Carbon::parse('2027-01-09 10:00:00', config('app.timezone')),
        ]);

        $interest = TeamChallengeResponse::create([
            'team_challenge_id' => $challenge->id,
            'responding_team_id' => $otherTeam->id,
            'responded_by_user_id' => $other->id,
            'response_type' => TeamChallengeResponse::TYPE_INTEREST,
            'contact_name' => 'Other',
            'contact_number' => '',
            'status' => TeamChallengeResponse::STATUS_PENDING,
        ]);

        Livewire::test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->set('interestTeamId', $otherTeam->id)
            ->call('submitInterest')
            ->assertForbidden();

        Livewire::test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->call('selectInterest', $interest->id)
            ->assertForbidden();

        Livewire::test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->call('declineInterest', $interest->id)
            ->assertForbidden();

        $this->assertSame(TeamChallenge::STATUS_OPEN, $challenge->fresh()->status);
        $this->assertSame(TeamChallengeResponse::STATUS_PENDING, $interest->fresh()->status);
    }

    public function test_random_team_id_query_param_is_ignored_if_not_eligible(): void
    {
        $user = User::factory()->create();
        $userTeam = $this->makeTeam($user, 'My Eligible XI', $user);

        $stranger = User::factory()->create();
        $strangerTeam = $this->makeTeam($stranger, 'Stranger XI', $stranger);

        // Passing stranger's team_id must be ignored and fall back to user's eligible team
        Livewire::actingAs($user)
            ->withQueryParams(['team_id' => $strangerTeam->id])
            ->test(LocalMatchCreate::class)
            ->assertSet('selectedTeamId', $userTeam->id);
    }
}
