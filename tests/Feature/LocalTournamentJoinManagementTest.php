<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalMyTournaments;
use App\Livewire\Pages\LocalTournamentManage;
use App\Mail\TournamentJoinRequestMail;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Models\User;
use App\Services\LocalTournamentJoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LocalTournamentJoinManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeTournament(User $organizer, array $overrides = []): LocalTournament
    {
        return LocalTournament::create(array_merge([
            'organizer_id' => $organizer->id,
            'name' => 'Test Cup',
            'slug' => 'test-cup-' . uniqid(),
            'category' => 'open',
            'ball_type' => 'tennis',
            'match_type' => 'limited_overs',
            'pitch_type' => 'turf',
            'max_overs' => 20,
            'players_per_side' => 2,
            'max_teams' => 2,
            'join_mode' => 'public',
            'status' => 'upcoming',
            'organizer_contact_name' => 'Organiser Joe',
            'organizer_contact_number' => '9876543210',
            'organizer_contact_visibility' => 'logged_in',
        ], $overrides));
    }

    private function makeTeam(User $captain, string $name = 'Team Alpha'): LocalTeam
    {
        $team = LocalTeam::create([
            'name' => $name,
            'slug' => 'team-' . uniqid(),
            'created_by' => $captain->id,
            'captain_user_id' => $captain->id,
        ]);

        LocalTeamMember::create(['local_team_id' => $team->id, 'player_name' => 'P1', 'role' => 'batsman']);
        LocalTeamMember::create(['local_team_id' => $team->id, 'player_name' => 'P2', 'role' => 'bowler']);

        return $team->load('members');
    }

    public function test_contact_visibility_and_phone_normalization(): void
    {
        $org = User::factory()->create();
        $viewer = User::factory()->create();
        $t = $this->makeTournament($org, ['organizer_contact_visibility' => 'logged_in']);

        $this->assertFalse($t->canViewOrganizerContact(null));
        $this->assertTrue($t->canViewOrganizerContact($viewer));

        $t->update(['organizer_contact_visibility' => 'hidden']);
        $this->assertFalse($t->canViewOrganizerContact($viewer));

        $t->update(['organizer_contact_visibility' => 'everyone']);
        $this->assertTrue($t->canViewOrganizerContact(null));

        $this->assertSame('tel:9876543210', LocalTournament::formatTelLink('9876543210'));
        $this->assertSame('https://wa.me/919876543210', LocalTournament::formatWhatsAppLink('9876543210'));
    }

    public function test_submit_approve_reject_reapply_limit_and_mail(): void
    {
        Mail::fake();
        $org = User::factory()->create(['email' => 'org@example.com']);
        $cap = User::factory()->create();
        $t = $this->makeTournament($org, ['max_teams' => 1]);
        $team = $this->makeTeam($cap, 'Strikers');
        $service = app(LocalTournamentJoinService::class);

        $memberIds = $team->members->pluck('id')->all();
        $req = $service->submitRequest($t, $team, $cap, '9876500000', $memberIds);
        $this->assertSame('pending', $req->status);
        $this->assertSame(1, LocalTournamentJoinService::inboxActionCountForUser($org));

        Mail::assertSent(TournamentJoinRequestMail::class, function ($mail) {
            return $mail->joinRequest->captain_contact_number === '9876500000'
                && $mail->slotsLeft === 1;
        });

        // Reject with reason
        $service->rejectRequest($t, $req, $org, 'Entry fee not confirmed');
        $this->assertSame('rejected', $req->fresh()->status);
        $this->assertSame('Entry fee not confirmed', $req->fresh()->rejection_reason);

        // Reapply #2
        $req2 = $service->submitRequest($t, $team, $cap, '9876500000', $memberIds);
        $this->assertSame(2, $req2->attempt_number);

        // Approve fills last slot
        $service->approveRequest($t, $req2, $org);
        $this->assertSame(0, $t->fresh()->slotsLeft());
        $this->assertSame(0, LocalTournamentJoinService::inboxActionCountForUser($org));

        // Second team submits as waitlist, cannot approve while full
        $cap2 = User::factory()->create();
        $team2 = $this->makeTeam($cap2, 'Challengers');
        $waitReq = $service->submitRequest($t, $team2, $cap2, '9999900000', $team2->members->pluck('id')->all());
        $this->assertTrue($waitReq->is_waitlist);

        $this->expectException(ValidationException::class);
        $service->approveRequest($t, $waitReq, $org);
    }

    public function test_non_organiser_cannot_open_manage_page(): void
    {
        $org = User::factory()->create();
        $other = User::factory()->create();
        $t = $this->makeTournament($org);

        $this->actingAs($other)
            ->get(route('local-cricket.tournaments.manage', $t->slug))
            ->assertForbidden();

        $this->actingAs($org)
            ->get(route('local-cricket.tournaments.manage', $t->slug))
            ->assertOk();
    }

    public function test_my_tournaments_page_loads_and_shows_inbox_badge(): void
    {
        $org = User::factory()->create();
        $cap = User::factory()->create();
        $t = $this->makeTournament($org);
        $team = $this->makeTeam($cap, 'Warriors');

        LocalTournamentJoinRequest::create([
            'local_tournament_id' => $t->id,
            'local_team_id' => $team->id,
            'user_id' => $cap->id,
            'captain_contact_number' => '9876543210',
            'selected_player_ids' => $team->members->pluck('id')->all(),
            'status' => 'pending',
        ]);

        Livewire::actingAs($org)
            ->test(LocalMyTournaments::class)
            ->assertSet('tab', 'inbox')
            ->assertSee('Warriors')
            ->assertSee('Test Cup');
    }

    public function test_close_reopen_cancel_and_invite_revoke(): void
    {
        $org = User::factory()->create();
        $t = $this->makeTournament($org, ['join_mode' => 'invite_only']);
        $service = app(LocalTournamentJoinService::class);

        $token = $service->regenerateInviteToken($t, $org);
        $this->assertTrue($t->fresh()->hasValidInviteToken($token));

        $service->revokeInviteToken($t, $org);
        $this->assertFalse($t->fresh()->hasValidInviteToken($token));

        $service->closeRegistration($t, $org);
        $this->assertTrue($t->fresh()->isEntryClosed());

        $service->reopenRegistration($t, $org);
        $this->assertFalse($t->fresh()->isEntryClosed());

        $service->cancelTournament($t, $org, 'Rainy weather');
        $this->assertSame('cancelled', $t->fresh()->status);
    }
}
