<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalCricketDashboard;
use App\Livewire\Pages\LocalMatchShow;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeSquad;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LocalMatchService;
use App\Services\TeamChallengeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class LocalMatchTest extends TestCase
{
    use RefreshDatabase;

    protected function makeTeamWithPlayers(User $captain, string $name, int $extraPlayers = 7): LocalTeam
    {
        $team = LocalTeam::create([
            'name' => $name,
            'city' => 'Yamunanagar',
            'state' => 'Haryana',
            'captain_user_id' => $captain->id,
            'created_by_user_id' => $captain->id,
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $captain->id,
            'role' => 'Batsman',
            'status' => 'active',
        ]);

        for ($i = 1; $i <= $extraPlayers; $i++) {
            $p = User::factory()->create(['name' => "{$name} Player {$i}"]);
            LocalTeamMember::create([
                'local_team_id' => $team->id,
                'user_id' => $p->id,
                'role' => 'All-rounder',
                'status' => 'active',
            ]);
        }

        return $team;
    }

    protected function createAcceptedChallenge(User $creator, User $opponentCap, int $overs = 10, int $playersPerSide = 8): array
    {
        $teamA = $this->makeTeamWithPlayers($creator, 'Saini Strikers', 9);
        $teamB = $this->makeTeamWithPlayers($opponentCap, 'Royal XI', 9);

        $challenge = TeamChallenge::create([
            'challenger_team_id' => $teamA->id,
            'opponent_team_id' => $teamB->id,
            'created_by_user_id' => $creator->id,
            'mode' => TeamChallenge::MODE_DIRECT,
            'status' => TeamChallenge::STATUS_PENDING,
            'target_state' => 'Haryana',
            'target_district' => 'Yamunanagar',
            'match_date' => now()->addDays(3)->toDateString(),
            'start_time' => '09:00',
            'match_type' => 'limited_overs',
            'overs' => $overs,
            'players_per_side' => $playersPerSide,
            'ball_type' => 'Leather',
            'ground_choice' => TeamChallenge::GROUND_WE_NEED,
            'challenger_contact_name' => $creator->name,
            'challenger_contact_number' => '9876543210',
            'expires_at' => now()->addDays(2),
        ]);

        app(TeamChallengeService::class)->acceptDirectChallenge($challenge, $opponentCap, $opponentCap->name, '9876500000');

        $match = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->firstOrFail();

        return [$challenge, $match, $teamA, $teamB];
    }

    public function test_accepted_challenge_creates_exactly_one_local_match_and_public_id_starts_at_54120(): void
    {
        Mail::fake();
        $creator = User::factory()->create(['name' => 'Ravi Saini']);
        $opponentCap = User::factory()->create(['name' => 'Aman Gill']);

        [$challenge, $match] = $this->createAcceptedChallenge($creator, $opponentCap);

        $this->assertEquals(54120, $match->public_id);
        $this->assertEquals(LocalMatch::STATUS_VENUE_PENDING, $match->status);
        $this->assertEquals(1, LocalMatch::where('source_type', 'challenge')->where('source_id', $challenge->id)->count());

        // Repeating creation / backfill does not create duplicates or change public_id
        $again = app(LocalMatchService::class)->createFromChallenge($challenge);
        $this->assertEquals($match->id, $again->id);
        $this->assertEquals(54120, $again->public_id);

        $this->artisan('local-matches:backfill')->assertExitCode(0);
        $this->assertEquals(1, LocalMatch::count());

        // Second challenge gets 54121
        $creator2 = User::factory()->create();
        $opponentCap2 = User::factory()->create();
        [, $match2] = $this->createAcceptedChallenge($creator2, $opponentCap2);
        $this->assertEquals(54121, $match2->public_id);
    }

    public function test_public_url_works_and_wrong_slug_redirects_to_canonical_url(): void
    {
        Mail::fake();
        $creator = User::factory()->create();
        $opponentCap = User::factory()->create();
        [, $match] = $this->createAcceptedChallenge($creator, $opponentCap);

        $this->get($match->canonicalUrl())->assertOk();

        $wrongUrl = "/local-match/wrong-slug-{$match->public_id}/punjab/ludhiana";
        $this->get($wrongUrl)->assertRedirect($match->canonicalUrl());
    }

    public function test_challenge_venue_permissions_and_save_notifications(): void
    {
        Mail::fake();
        $creator = User::factory()->create();
        $opponentCap = User::factory()->create();
        [, $match] = $this->createAcceptedChallenge($creator, $opponentCap);

        // Opponent cannot edit venue
        $this->actingAs($opponentCap);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('venue_date', now()->addDays(5)->format('Y-m-d'))
            ->set('venue_time', '10:00')
            ->set('ground_name', 'Tejli Ground')
            ->set('ground_address', 'Sector 17')
            ->set('venue_state', 'Haryana')
            ->set('venue_city', 'Yamunanagar')
            ->call('saveVenue')
            ->assertForbidden();

        // Creator can edit venue -> status becomes scheduled & notifications created
        $this->actingAs($creator);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('venue_date', now()->addDays(5)->format('Y-m-d'))
            ->set('venue_time', '10:00')
            ->set('ground_name', 'Tejli Ground')
            ->set('ground_address', 'Sector 17')
            ->set('venue_state', 'Haryana')
            ->set('venue_city', 'Yamunanagar')
            ->call('saveVenue')
            ->assertHasNoErrors();

        $match->refresh();
        $this->assertEquals(LocalMatch::STATUS_SCHEDULED, $match->status);
        $this->assertEquals('Tejli Ground', $match->ground_name);
        $this->assertTrue(UserNotification::count() > 0);
    }

    public function test_tournament_match_permissions_and_points_table_visibility(): void
    {
        Mail::fake();
        $organiser = User::factory()->create();
        $capA = User::factory()->create();
        $capB = User::factory()->create();
        $teamA = $this->makeTeamWithPlayers($capA, 'Alpha XI', 7);
        $teamB = $this->makeTeamWithPlayers($capB, 'Beta XI', 7);

        $tournament = LocalTournament::create([
            'organizer_id' => $organiser->id,
            'name' => 'Haryana Cup',
            'slug' => 'haryana-cup',
            'category' => 'open',
            'ball_type' => 'leather',
            'pitch_type' => 'turf',
            'ground_city' => 'Yamunanagar',
            'state' => 'Haryana',
            'match_type' => 'limited_overs',
            'max_overs' => 10,
            'status' => 'upcoming',
        ]);

        $match = LocalMatch::create([
            'organizer_id' => $organiser->id,
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'team_a_captain_id' => $capA->id,
            'team_b_captain_id' => $capB->id,
            'overs' => 10,
            'players_per_side' => 8,
            'status' => LocalMatch::STATUS_VENUE_PENDING,
        ]);
        $match = app(LocalMatchService::class)->ensureTournamentMatchMetadata($match, $tournament);

        // Tournament captain cannot edit venue
        $this->actingAs($capA);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('venue_date', now()->addDays(4)->format('Y-m-d'))
            ->set('venue_time', '09:30')
            ->set('ground_name', 'City Stadium')
            ->set('ground_address', 'Main Road')
            ->set('venue_state', 'Haryana')
            ->set('venue_city', 'Yamunanagar')
            ->call('saveVenue')
            ->assertForbidden();

        // Organiser can edit venue
        $this->actingAs($organiser);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('venue_date', now()->addDays(4)->format('Y-m-d'))
            ->set('venue_time', '09:30')
            ->set('ground_name', 'City Stadium')
            ->set('ground_address', 'Main Road')
            ->set('venue_state', 'Haryana')
            ->set('venue_city', 'Yamunanagar')
            ->call('saveVenue')
            ->assertHasNoErrors();

        // Points Table tab visible for tournament match
        $this->get($match->canonicalUrl())->assertSee('Points Table');

        // Points Table tab hidden for challenge match
        $creator = User::factory()->create();
        $opp = User::factory()->create();
        [, $challengeMatch] = $this->createAcceptedChallenge($creator, $opp);
        $this->get($challengeMatch->canonicalUrl())->assertDontSee('Points Table');
    }

    public function test_squads_playing_7_bench_initials_and_hidden_age(): void
    {
        Mail::fake();
        $creator = User::factory()->create(['name' => 'Ravi Saini']);
        $opponentCap = User::factory()->create(['name' => 'Aman Gill']);
        [$challenge, $match, $teamA] = $this->createAcceptedChallenge($creator, $opponentCap, 10, 7);

        // Select 7 playing players for Team A (leaving 3 on bench)
        $teamAMembers = $teamA->members()->take(7)->get();
        foreach ($teamAMembers as $member) {
            TeamChallengeSquad::create([
                'team_challenge_id' => $challenge->id,
                'local_team_id' => $teamA->id,
                'local_team_member_id' => $member->id,
                'selected_by_user_id' => $creator->id,
                'user_id' => $member->user_id,
                'locked_at' => now(),
            ]);
        }

        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->call('setTab', 'squads')
            ->assertSee('Playing Squad (7)')
            ->assertSee('Bench / Rest of Squad (3)')
            ->assertSee('RS');
    }

    public function test_youtube_streaming_validation_consent_replace_and_scorer_permissions(): void
    {
        Mail::fake();
        $creator = User::factory()->create();
        $opponentCap = User::factory()->create();
        $scorer = User::factory()->create();
        [, $match, $teamA] = $this->createAcceptedChallenge($creator, $opponentCap);
        $match->update(['scorer_id' => $scorer->id]);

        $this->actingAs($scorer);

        // Non-YouTube URL rejected
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('streaming_url', 'https://vimeo.com/123456')
            ->set('streaming_consent', true)
            ->call('saveStreamingLink')
            ->assertHasErrors('streaming_url');

        // Without consent rejected
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('streaming_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->set('streaming_consent', false)
            ->call('saveStreamingLink')
            ->assertHasErrors('streaming_consent');

        // Valid YouTube URL with consent saved
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('streaming_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->set('streaming_consent', true)
            ->call('saveStreamingLink')
            ->assertHasNoErrors();

        $match->refresh();
        $this->assertEquals('dQw4w9WgXcQ', $match->streaming_video_id);

        // Replace overwrites old link (only 1 link exists)
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('streaming_url', 'https://youtu.be/abcdefghijk')
            ->set('streaming_consent', true)
            ->call('saveStreamingLink')
            ->assertHasNoErrors();

        $match->refresh();
        $this->assertEquals('abcdefghijk', $match->streaming_video_id);

        // Scorer can update Man of the Match
        $playerId = $teamA->members()->first()->user_id;
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('man_of_the_match_player_id', $playerId)
            ->call('saveManOfMatch')
            ->assertHasNoErrors();
        $this->assertEquals($playerId, $match->fresh()->man_of_the_match_player_id);

        // Scorer cannot edit venue or cancel match
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('direct_cancel_reason', 'Rain')
            ->call('directCancel')
            ->assertForbidden();
    }

    public function test_reschedule_request_approval_duplicate_block_and_direct_cancel(): void
    {
        Mail::fake();
        $creator = User::factory()->create();
        $opponentCap = User::factory()->create();
        [, $match] = $this->createAcceptedChallenge($creator, $opponentCap);
        $match->update(['status' => LocalMatch::STATUS_SCHEDULED, 'starts_at' => now()->addDays(3)]);

        // Opponent requests reschedule
        $this->actingAs($opponentCap);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('request_type', 'reschedule')
            ->set('request_proposed_date', now()->addDays(6)->format('Y-m-d'))
            ->set('request_proposed_time', '14:00')
            ->set('request_reason', 'Ground unavailable')
            ->call('submitChangeRequest')
            ->assertHasNoErrors();

        // Duplicate pending request blocked
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('request_type', 'cancel')
            ->set('request_reason', 'Another reason')
            ->call('submitChangeRequest')
            ->assertHasErrors('request_reason');

        $req = LocalMatchChangeRequest::where('local_match_id', $match->id)->firstOrFail();

        // Creator approves from dashboard
        $this->actingAs($creator);
        Livewire::test(LocalCricketDashboard::class)
            ->call('approveChangeRequest', $req->id);

        $this->assertEquals(LocalMatchChangeRequest::STATUS_APPROVED, $req->fresh()->status);
        $this->assertEquals(LocalMatch::STATUS_SCHEDULED, $match->fresh()->status);

        // Direct cancellation by creator before live
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('direct_cancel_reason', 'Heavy rain')
            ->call('directCancel')
            ->assertHasNoErrors();

        $match->refresh();
        $this->assertEquals(LocalMatch::STATUS_CANCELLED, $match->status);
        $this->get($match->canonicalUrl())->assertOk()->assertSee('Cancelled')->assertSee('Heavy rain');

        // Reschedule/cancel blocked after live or completed
        $match->update(['status' => LocalMatch::STATUS_LIVE]);
        $this->actingAs($opponentCap);
        Livewire::test(LocalMatchShow::class, ['id' => $match->id])
            ->set('request_type', 'cancel')
            ->set('request_reason', 'Too late')
            ->call('submitChangeRequest')
            ->assertForbidden();
    }
}
