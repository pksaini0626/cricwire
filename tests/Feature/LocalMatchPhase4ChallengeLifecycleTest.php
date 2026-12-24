<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalChallengeShow;
use App\Livewire\Pages\LocalCricketDashboard;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\TeamChallenge;
use App\Models\User;
use App\Services\TeamChallengeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchPhase4ChallengeLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function createTwoTeamsAndUsers(): array
    {
        Mail::fake();
        $capA = User::factory()->create();
        $capB = User::factory()->create();
        $thirdUser = User::factory()->create();

        $teamA = LocalTeam::create([
            'name' => 'Alpha XI',
            'slug' => 'alpha-' . uniqid(),
            'city' => 'Mumbai',
            'captain_user_id' => $capA->id,
            'created_by_user_id' => $capA->id,
        ]);
        $teamB = LocalTeam::create([
            'name' => 'Beta XI',
            'slug' => 'beta-' . uniqid(),
            'city' => 'Mumbai',
            'captain_user_id' => $capB->id,
            'created_by_user_id' => $capB->id,
        ]);

        LocalTeamMember::create(['local_team_id' => $teamA->id, 'user_id' => $capA->id, 'player_name' => 'Cap A', 'is_verified' => true, 'status' => 'active']);
        LocalTeamMember::create(['local_team_id' => $teamB->id, 'user_id' => $capB->id, 'player_name' => 'Cap B', 'is_verified' => true, 'status' => 'active']);

        $service = app(TeamChallengeService::class);

        return compact('capA', 'capB', 'thirdUser', 'teamA', 'teamB', 'service');
    }

    private function baseData(int $opponentId, ?Carbon $matchTime = null): array
    {
        $dt = $matchTime ?? now('Asia/Kolkata')->addDays(3)->setTime(9, 0);

        return [
            'mode' => TeamChallenge::MODE_DIRECT,
            'opponent_team_id' => $opponentId,
            'target_state' => 'Maharashtra',
            'target_district' => 'Mumbai',
            'match_date' => $dt->format('Y-m-d'),
            'start_time' => $dt->format('H:i'),
            'match_type' => 'limited_overs',
            'overs' => 20,
            'players_per_side' => 11,
            'ball_type' => 'leather',
            'ground_choice' => TeamChallenge::GROUND_WE_NEED,
            'challenger_contact_name' => 'Cap A',
            'challenger_contact_number' => '9876543210',
        ];
    }

    public function test_counter_11v11_to_7v7_creates_7v7_match_and_enforces_max_2_counters(): void
    {
        $s = $this->createTwoTeamsAndUsers();
        $challenge = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id));

        // Third user cannot counter
        try {
            $s['service']->sendCounter($challenge, $s['teamB'], $s['thirdUser'], ['players_per_side' => 7], 'Third', '9000000000');
            $this->fail('Expected ValidationException for third user counter');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('auth', $e->errors());
        }

        // Counter #1: B counters to 8v8
        $s['service']->sendCounter($challenge, $s['teamB'], $s['capB'], ['players_per_side' => 8, 'overs' => 12], 'Cap B', '9876543211');
        // Counter #2: A counters to 7v7
        $c2 = $s['service']->sendCounter($challenge->fresh(), $s['teamA'], $s['capA'], ['players_per_side' => 7, 'overs' => 10], 'Cap A', '9876543210');

        // Counter #3: must fail (max 2 counters)
        try {
            $s['service']->sendCounter($challenge->fresh(), $s['teamB'], $s['capB'], ['players_per_side' => 6], 'Cap B', '9876543211');
            $this->fail('Expected ValidationException on 3rd counter');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('counter', $e->errors());
        }

        // B accepts Counter #2 (7v7) -> created LocalMatch must have players_per_side = 7
        $s['service']->acceptCounter($challenge->fresh(), $c2, $s['capB']);

        $this->assertDatabaseHas('local_matches', [
            'source_type' => LocalMatch::SOURCE_CHALLENGE,
            'source_id' => $challenge->id,
            'players_per_side' => 7,
            'overs' => 10,
        ]);
    }

    public function test_rejected_and_expired_challenges_cannot_be_accepted(): void
    {
        $s = $this->createTwoTeamsAndUsers();
        $rejected = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id));
        $s['service']->declineDirectChallenge($rejected, $s['capB']);

        try {
            $s['service']->acceptDirectChallenge($rejected->fresh(), $s['capB'], 'Cap B', '9876543211');
            $this->fail('Expected ValidationException on rejected challenge');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Expiry calculation: 48h vs 2h before match (whichever is earlier)
        $now = now('Asia/Kolkata');
        $nearMatch = $now->copy()->addHours(10);
        $this->assertEquals(
            $nearMatch->copy()->subHours(2)->timestamp,
            $s['service']->calculateExpiry($nearMatch, $now)->timestamp
        );

        $farMatch = $now->copy()->addDays(5);
        $this->assertEquals(
            $now->copy()->addHours(48)->timestamp,
            $s['service']->calculateExpiry($farMatch, $now)->timestamp
        );

        // Expired challenge cannot be accepted
        $expired = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id, now('Asia/Kolkata')->addDays(4)));
        $expired->update(['expires_at' => now('Asia/Kolkata')->subMinute()]);

        try {
            $s['service']->acceptDirectChallenge($expired->fresh(), $s['capB'], 'Cap B', '9876543211');
            $this->fail('Expected ValidationException on expired challenge');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
        $s['service']->expireChallenges();
        $this->assertSame(TeamChallenge::STATUS_EXPIRED, $expired->fresh()->status);
    }

    public function test_cancel_late_flag_after_toss_block_and_reschedule_proposal(): void
    {
        $s = $this->createTwoTeamsAndUsers();
        $soon = now('Asia/Kolkata')->addHours(12);
        $challenge = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id, $soon));
        $accepted = $s['service']->acceptDirectChallenge($challenge, $s['capB'], 'Cap B', '9876543211');

        // Third user cannot cancel
        try {
            $s['service']->cancelChallenge($accepted, $s['thirdUser'], 'Third party cancel');
            $this->fail('Expected ValidationException for third user cancel');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('auth', $e->errors());
        }

        // Cancel within 24 hours marks is_late_cancellation = true
        $cancelled = $s['service']->cancelChallenge($accepted, $s['capA'], 'Ground unavailable');
        $this->assertSame(TeamChallenge::STATUS_CANCELLED, $cancelled->status);
        $this->assertTrue((bool) $cancelled->is_late_cancellation);

        // Reschedule is a proposal: old date/time stays active until accepted
        $future = now('Asia/Kolkata')->addDays(4)->setTime(10, 0);
        $ch2 = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id, $future));
        $acc2 = $s['service']->acceptDirectChallenge($ch2, $s['capB'], 'Cap B', '9876543211');
        $match = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)->where('source_id', $acc2->id)->firstOrFail();
        $match->update(['status' => LocalMatch::STATUS_SCHEDULED]);
        $originalStartsAt = $match->starts_at->format('Y-m-d H:i');

        // Third user cannot submit reschedule
        Livewire::actingAs($s['thirdUser'])
            ->test(LocalMatchShow::class, ['id' => $match->id])
            ->set('request_type', 'reschedule')
            ->set('request_proposed_date', $future->copy()->addDay()->format('Y-m-d'))
            ->set('request_proposed_time', '15:30')
            ->set('request_reason', 'Rain')
            ->call('submitChangeRequest')
            ->assertForbidden();

        // Opponent captain proposes reschedule -> old starts_at stays active
        $newDate = $future->copy()->addDay()->format('Y-m-d');
        Livewire::actingAs($s['capB'])
            ->test(LocalMatchShow::class, ['id' => $match->id])
            ->set('request_type', 'reschedule')
            ->set('request_proposed_date', $newDate)
            ->set('request_proposed_time', '15:30')
            ->set('request_reason', 'Rain forecast')
            ->call('submitChangeRequest')
            ->assertHasNoErrors();

        $this->assertSame($originalStartsAt, $match->fresh()->starts_at->format('Y-m-d H:i'));

        // Challenger captain approves reschedule -> new date/time becomes active
        $req = LocalMatchChangeRequest::where('local_match_id', $match->id)->firstOrFail();
        Livewire::actingAs($s['capA'])
            ->test(LocalCricketDashboard::class)
            ->call('approveChangeRequest', $req->id);

        $this->assertSame("{$newDate} 15:30", $match->fresh()->starts_at->format('Y-m-d H:i'));

        // After toss, cancel must fail
        $match->update(['toss_status' => LocalMatch::TOSS_COMPLETED]);
        try {
            $s['service']->cancelChallenge($acc2->fresh(), $s['capA'], 'Late cancel');
            $this->fail('Expected ValidationException after toss');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }
    }

    public function test_local_challenge_show_counter_button_works_even_with_locked_captain_member(): void
    {
        $s = $this->createTwoTeamsAndUsers();
        $challenge = $s['service']->createChallenge($s['capA'], $s['teamA'], $this->baseData($s['teamB']->id));

        Livewire::actingAs($s['capB'])
            ->test(LocalChallengeShow::class, ['challenge' => $challenge])
            ->assertSet('showCounterForm', false)
            ->toggle('showCounterForm')
            ->assertSet('showCounterForm', true)
            ->set('actionContactName', 'Cap B')
            ->set('actionContactNumber', '9876543211')
            ->set('counterOvers', 15)
            ->set('actionMessage', 'Let us play 15 overs')
            ->call('sendCounter')
            ->assertHasNoErrors()
            ->assertSet('showCounterForm', false);

        $this->assertSame(TeamChallenge::STATUS_COUNTERED, $challenge->fresh()->status);
        $this->assertDatabaseHas('team_challenge_responses', [
            'team_challenge_id' => $challenge->id,
            'responding_team_id' => $s['teamB']->id,
            'response_type' => 'counter',
            'message' => 'Let us play 15 overs',
        ]);
    }

    public function test_local_challenge_show_lock_final_squad_accepts_direct_ids(): void
    {
        $s = $this->createTwoTeamsAndUsers();
        $data = $this->baseData($s['teamB']->id);
        $data['players_per_side'] = 5;
        $challenge = $s['service']->createChallenge($s['capA'], $s['teamA'], $data);
        $accepted = $s['service']->acceptDirectChallenge($challenge, $s['capB'], 'Cap B', '9876543211');

        $extraMembers = [];
        for ($i = 1; $i <= 5; $i++) {
            $extraMembers[] = \App\Models\LocalTeamMember::create([
                'local_team_id' => $s['teamB']->id,
                'player_name' => "Player {$i}",
                'role' => 'all_rounder',
                'status' => 'active',
            ])->id;
        }

        $playingIds = array_slice($extraMembers, 0, 4); // + capB auto-locked = 5
        $extraIds = [$extraMembers[4]];

        Livewire::actingAs($s['capB'])
            ->test(LocalChallengeShow::class, ['challenge' => $accepted])
            ->call('lockFinalSquad', $playingIds, $extraIds)
            ->assertHasNoErrors();

        $this->assertNotNull($accepted->fresh()->opponent_squad_locked_at);
    }
}
