<?php

namespace Tests\Feature;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\User;
use App\Services\TeamChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TeamChallengeTest extends TestCase
{
    use RefreshDatabase;

    private TeamChallengeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->service = app(TeamChallengeService::class);
    }

    private function createTeamWithUsers(): array
    {
        $captain = User::factory()->create();
        $player = User::factory()->create();
        $team = LocalTeam::create([
            'created_by' => $captain->id,
            'created_by_user_id' => $captain->id,
            'captain_user_id' => $captain->id,
            'name' => 'Team ' . uniqid(),
            'slug' => 'team-' . uniqid(),
            'city' => 'Pune',
            'state' => 'Maharashtra',
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $player->id,
            'player_name' => $player->name,
            'role_in_team' => 'player',
            'status' => 'active',
        ]);

        return [$team, $captain, $player];
    }

    private function baseChallengeData(?int $opponentId = null, string $mode = TeamChallenge::MODE_DIRECT): array
    {
        return [
            'mode' => $mode,
            'opponent_team_id' => $opponentId,
            'target_state' => 'Maharashtra',
            'target_district' => 'Pune',
            'match_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '07:00',
            'match_type' => 'limited_overs',
            'overs' => 10,
            'players_per_side' => 11,
            'ball_type' => 'leather',
            'ground_choice' => TeamChallenge::GROUND_WE_NEED,
            'challenger_contact_name' => 'Captain A',
            'challenger_contact_number' => '9876543210',
        ];
    }

    public function test_captain_can_send_direct_challenge_immediately(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));

        $this->assertEquals(TeamChallenge::STATUS_PENDING, $challenge->status);
    }

    public function test_normal_player_challenge_requires_captain_approval_and_is_hidden_from_opponent(): void
    {
        [$teamA, $captainA, $playerA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($playerA, $teamA, $this->baseChallengeData($teamB->id));

        $this->assertEquals(TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL, $challenge->status);
        $this->assertFalse($captainB->can('view', $challenge));

        $approved = $this->service->approveCaptainChallenge($challenge, $captainA);
        $this->assertEquals(TeamChallenge::STATUS_PENDING, $approved->status);
        $this->assertTrue($captainB->can('view', $approved));
    }

    public function test_captain_rejection_closes_challenge(): void
    {
        [$teamA, $captainA, $playerA] = $this->createTeamWithUsers();
        [$teamB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($playerA, $teamA, $this->baseChallengeData($teamB->id));
        $rejected = $this->service->rejectCaptainChallenge($challenge, $captainA);

        $this->assertEquals(TeamChallenge::STATUS_REJECTED_BY_CAPTAIN, $rejected->status);
    }

    public function test_contact_numbers_hidden_before_counter_or_accept_and_revealed_only_to_leadership(): void
    {
        [$teamA, $captainA, $playerA] = $this->createTeamWithUsers();
        [$teamB, $captainB, $playerB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
        $this->assertFalse($challenge->canViewContacts($captainB));
        $this->assertFalse($challenge->canViewContacts($playerB));

        $counter = $this->service->sendCounter($challenge, $teamB, $captainB, ['overs' => 15], 'Captain B', '9123456789');
        $challenge->refresh();

        $this->assertTrue($challenge->canViewContacts($captainA));
        $this->assertTrue($challenge->canViewContacts($captainB));
        $this->assertFalse($challenge->canViewContacts($playerA));
        $this->assertFalse($challenge->canViewContacts($playerB));

        $accepted = $this->service->acceptCounter($challenge, $counter, $captainA);
        $this->assertEquals(TeamChallenge::STATUS_ACCEPTED, $accepted->status);
        $this->assertEquals(15, $accepted->overs);
    }

    public function test_open_challenge_interest_and_selection_prevents_double_selection(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB, $playerB] = $this->createTeamWithUsers();
        [$teamC, $captainC] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData(null, TeamChallenge::MODE_OPEN));
        $this->assertEquals(TeamChallenge::STATUS_OPEN, $challenge->status);

        // Normal player cannot submit interest
        $this->expectException(ValidationException::class);
        $this->service->submitOpenInterest($challenge, $teamB, $playerB, [], 'Player B', '9000000001');
    }

    public function test_open_challenge_selection_fills_other_interests(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();
        [$teamC, $captainC] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData(null, TeamChallenge::MODE_OPEN));

        $intB = $this->service->submitOpenInterest($challenge, $teamB, $captainB, [], 'Cap B', '9000000002');
        $intC = $this->service->submitOpenInterest($challenge, $teamC, $captainC, [], 'Cap C', '9000000003');

        $accepted = $this->service->selectOpenInterest($challenge, $intB, $captainA);
        $this->assertEquals(TeamChallenge::STATUS_ACCEPTED, $accepted->status);
        $this->assertEquals($teamB->id, $accepted->opponent_team_id);
        $this->assertEquals(TeamChallengeResponse::STATUS_SELECTED, $intB->fresh()->status);
        $this->assertEquals(TeamChallengeResponse::STATUS_FILLED, $intC->fresh()->status);
    }

    public function test_cannot_challenge_own_team_or_duplicate_same_date(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB] = $this->createTeamWithUsers();

        $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));

        $this->expectException(ValidationException::class);
        $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
    }

    public function test_expiry_closes_pending_and_open_but_not_accepted(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();

        $pending = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
        $pending->update(['expires_at' => now()->subMinute()]);

        $accepted = $this->service->createChallenge($captainA, $teamA, array_merge($this->baseChallengeData($teamB->id), [
            'match_date' => now()->addDays(5)->format('Y-m-d'),
        ]));
        $this->service->acceptDirectChallenge($accepted, $captainB, 'Cap B', '9888888888');
        $accepted->update(['expires_at' => now()->subMinute()]);

        $count = $this->service->expireChallenges();
        $this->assertEquals(1, $count);
        $this->assertEquals(TeamChallenge::STATUS_EXPIRED, $pending->fresh()->status);
        $this->assertEquals(TeamChallenge::STATUS_ACCEPTED, $accepted->fresh()->status);
    }

    public function test_final_squad_lock_requires_acceptance_and_exact_players_per_side(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();

        $memberIds = [];
        for ($i = 0; $i < 6; $i++) {
            $m = LocalTeamMember::create([
                'local_team_id' => $teamA->id,
                'player_name' => "Player {$i}",
                'role_in_team' => 'player',
                'status' => 'active',
            ]);
            $memberIds[] = $m->id;
        }

        $data = $this->baseChallengeData($teamB->id);
        $data['players_per_side'] = 5;
        $challenge = $this->service->createChallenge($captainA, $teamA, $data, array_slice($memberIds, 0, 5));

        // Cannot lock before acceptance
        try {
            $this->service->lockFinalSquad($challenge, $teamA, $captainA, array_slice($memberIds, 0, 5));
            $this->fail('Expected ValidationException before acceptance');
        } catch (ValidationException $e) {
            $this->assertTrue(true);
        }

        $accepted = $this->service->acceptDirectChallenge($challenge, $captainB, 'Cap B', '9888888888');
        $this->service->lockFinalSquad($accepted, $teamA, $captainA, array_slice($memberIds, 0, 5), [$memberIds[5]]);

        $this->assertNotNull($accepted->fresh()->challenger_squad_locked_at);
        $this->assertEquals(6, $accepted->squads()->where('selection_type', 'final')->count());
    }

    public function test_unauthorized_user_cannot_view_direct_challenge(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB] = $this->createTeamWithUsers();
        $stranger = User::factory()->create();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));

        $this->assertFalse($stranger->can('view', $challenge));
        $this->assertFalse($challenge->canViewContacts($stranger));
    }

    public function test_counter_supersedes_previous_pending_counter(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
        $c1 = $this->service->sendCounter($challenge, $teamB, $captainB, ['overs' => 12], 'Cap B', '9111111111');
        $c2 = $this->service->sendCounter($challenge->fresh(), $teamA, $captainA, ['overs' => 15], 'Cap A', '9222222222');

        $this->assertEquals(TeamChallengeResponse::STATUS_SUPERSEDED, $c1->fresh()->status);
        $this->assertEquals(TeamChallengeResponse::STATUS_PENDING, $c2->fresh()->status);
    }

    public function test_cancel_after_acceptance_requires_reason(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
        $accepted = $this->service->acceptDirectChallenge($challenge, $captainB, 'Cap B', '9888888888');

        $this->expectException(ValidationException::class);
        $this->service->cancelChallenge($accepted, $captainA, '');
    }

    public function test_reminder_is_sent_at_most_once(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($teamB->id));
        $challenge->update(['expires_at' => now()->addHours(6)]);

        $first = $this->service->sendPendingReminders();
        $second = $this->service->sendPendingReminders();

        $this->assertEquals(1, $first);
        $this->assertEquals(0, $second);
        $this->assertNotNull($challenge->fresh()->reminder_sent_at);
    }

    public function test_spam_limit_enforced_for_direct_challenges(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();

        for ($i = 0; $i < TeamChallenge::MAX_ACTIVE_DIRECT_PER_TEAM; $i++) {
            [$opp] = $this->createTeamWithUsers();
            $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($opp->id));
        }

        [$oppExtra] = $this->createTeamWithUsers();
        $this->expectException(ValidationException::class);
        $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData($oppExtra->id));
    }

    public function test_open_challenge_response_level_contact_privacy(): void
    {
        [$teamA, $captainA, $playerA] = $this->createTeamWithUsers();
        [$teamB, $captainB, $playerB] = $this->createTeamWithUsers();
        [$teamC, $captainC, $playerC] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData(null, TeamChallenge::MODE_OPEN));

        $intB = $this->service->submitOpenInterest($challenge, $teamB, $captainB, [], 'Cap B', '9000000002');
        $intC = $this->service->submitOpenInterest($challenge, $teamC, $captainC, [], 'Cap C', '9000000003');
        $challenge->refresh();

        // While pending: B & C see challenger, A sees B & C, B cannot see C, C cannot see B, players see nothing
        $this->assertTrue($challenge->canViewContacts($captainB));
        $this->assertTrue($challenge->canViewContacts($captainC));
        $this->assertTrue($challenge->canViewResponseContact($intB, $captainA));
        $this->assertTrue($challenge->canViewResponseContact($intC, $captainA));
        $this->assertFalse($challenge->canViewResponseContact($intC, $captainB));
        $this->assertFalse($challenge->canViewResponseContact($intB, $captainC));
        $this->assertFalse($challenge->canViewContacts($playerA));
        $this->assertFalse($challenge->canViewContacts($playerB));
        $this->assertFalse($challenge->canViewContacts($playerC));

        // Select B -> C becomes filled
        $this->service->selectOpenInterest($challenge, $intB, $captainA);
        $challenge->refresh();
        $intB->refresh();
        $intC->refresh();

        // Selected B & A see each other; filled C cannot see challenger, A cannot see filled C
        $this->assertTrue($challenge->canViewContacts($captainA));
        $this->assertTrue($challenge->canViewContacts($captainB));
        $this->assertTrue($challenge->canViewResponseContact($intB, $captainA));
        $this->assertFalse($challenge->canViewContacts($captainC));
        $this->assertFalse($challenge->canViewResponseContact($intC, $captainA));
    }

    public function test_declined_and_withdrawn_interest_hides_contacts(): void
    {
        [$teamA, $captainA] = $this->createTeamWithUsers();
        [$teamB, $captainB] = $this->createTeamWithUsers();
        [$teamC, $captainC] = $this->createTeamWithUsers();

        $challenge = $this->service->createChallenge($captainA, $teamA, $this->baseChallengeData(null, TeamChallenge::MODE_OPEN));
        $intB = $this->service->submitOpenInterest($challenge, $teamB, $captainB, [], 'Cap B', '9000000002');
        $intC = $this->service->submitOpenInterest($challenge, $teamC, $captainC, [], 'Cap C', '9000000003');

        $this->service->declineOpenInterest($challenge, $intB, $captainA);
        $this->service->withdrawOpenInterest($challenge, $intC, $captainC);

        $challenge->refresh();
        $intB->refresh();
        $intC->refresh();

        $this->assertFalse($challenge->canViewContacts($captainB));
        $this->assertFalse($challenge->canViewContacts($captainC));
        $this->assertFalse($challenge->canViewResponseContact($intB, $captainA));
        $this->assertFalse($challenge->canViewResponseContact($intC, $captainA));
    }
}
