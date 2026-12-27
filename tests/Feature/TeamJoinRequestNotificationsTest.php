<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalTeamJoin;
use App\Livewire\Pages\LocalTeamShow;
use App\Mail\TeamJoinRequestAcceptedMail;
use App\Mail\TeamJoinRequestReceivedMail;
use App\Mail\TeamJoinRequestRejectedMail;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TeamJoinRequestNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_join_request_emails_and_notifies_admin_and_captain(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $captain = User::factory()->create(['email' => 'captain@example.com']);
        $player = User::factory()->create(['name' => 'New Player', 'email' => 'player@example.com']);

        $team = LocalTeam::create([
            'created_by' => $admin->id,
            'created_by_user_id' => $admin->id,
            'admin_user_id' => $admin->id,
            'captain_user_id' => $captain->id,
            'name' => 'City Strikers',
            'slug' => 'city-strikers-' . Str::random(5),
            'team_token' => Str::random(16),
        ]);

        Livewire::actingAs($player)
            ->test(LocalTeamJoin::class, ['token' => $team->team_token])
            ->call('requestToJoinTeam');

        Mail::assertSent(TeamJoinRequestReceivedMail::class, fn ($m) => $m->hasTo('admin@example.com'));
        Mail::assertSent(TeamJoinRequestReceivedMail::class, fn ($m) => $m->hasTo('captain@example.com'));

        $this->assertSame(
            2,
            UserNotification::where('type', UserNotification::TYPE_TEAM_JOIN_REQUEST)
                ->whereIn('user_id', [$admin->id, $captain->id])
                ->count()
        );
    }

    public function test_approving_join_request_emails_player_with_team_link(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $player = User::factory()->create(['email' => 'accepted@example.com']);

        $team = LocalTeam::create([
            'created_by' => $admin->id,
            'created_by_user_id' => $admin->id,
            'admin_user_id' => $admin->id,
            'captain_user_id' => $admin->id,
            'name' => 'City Strikers',
            'slug' => 'city-strikers-' . Str::random(5),
            'team_token' => Str::random(16),
        ]);

        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $player->id,
            'player_name' => $player->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(LocalTeamShow::class, ['slug' => $team->slug])
            ->call('approveRequest', $member->id);

        $this->assertSame('active', $member->fresh()->status);

        Mail::assertSent(TeamJoinRequestAcceptedMail::class, function ($m) use ($player, $team) {
            return $m->hasTo($player->email)
                && $m->team->id === $team->id;
        });
    }

    public function test_rejecting_join_request_emails_player_with_browse_teams_location_link(): void
    {
        Mail::fake();

        $admin = User::factory()->create();
        $player = User::factory()->create([
            'email' => 'rejected@example.com',
            'state' => 'Maharashtra',
            'city' => 'Pune',
        ]);

        $team = LocalTeam::create([
            'created_by' => $admin->id,
            'created_by_user_id' => $admin->id,
            'admin_user_id' => $admin->id,
            'captain_user_id' => $admin->id,
            'name' => 'City Strikers',
            'slug' => 'city-strikers-' . Str::random(5),
            'team_token' => Str::random(16),
        ]);

        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $player->id,
            'player_name' => $player->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'status' => 'pending',
        ]);

        Livewire::actingAs($admin)
            ->test(LocalTeamShow::class, ['slug' => $team->slug])
            ->call('rejectRequest', $member->id);

        $this->assertDatabaseMissing('local_team_members', ['id' => $member->id]);

        Mail::assertSent(TeamJoinRequestRejectedMail::class, function ($m) use ($player) {
            return $m->hasTo($player->email)
                && str_contains($m->browseTeamsUrl, 'state=Maharashtra')
                && str_contains($m->browseTeamsUrl, 'city=Pune');
        });
    }
}
