<?php

namespace Tests\Feature;

use App\Livewire\Components\UserCricketProfile;
use App\Livewire\Pages\LocalPlayerShow;
use App\Livewire\Pages\LocalTeamCreate;
use App\Livewire\Pages\LocalTeamShow;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LocalTeamShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_captain_can_add_15_players_including_unverified_players(): void
    {
        $captain = User::factory()->create();

        $team = LocalTeam::create([
            'name' => 'Test Strikers',
            'slug' => 'test-strikers',
            'captain_user_id' => $captain->id,
            'admin_user_id' => $captain->id,
            'created_by_user_id' => $captain->id,
            'team_token' => 'test-token-123',
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $captain->id,
            'player_name' => $captain->name,
            'is_verified' => true,
            'role_in_team' => 'captain',
            'is_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($captain);

        $component = Livewire::test(LocalTeamShow::class, ['slug' => $team->slug]);

        for ($i = 2; $i <= 15; $i++) {
            $component
                ->set('unverifiedName', "Unverified Player {$i}")
                ->set('unverifiedAge', 20 + ($i % 10))
                ->set('unverifiedPlayingRole', 'Batsman')
                ->call('addUnverifiedPlayer')
                ->assertHasNoErrors();
        }

        $this->assertEquals(15, LocalTeamMember::where('local_team_id', $team->id)->where('status', 'active')->count());
        $component->assertSee('Unverified Player 15');

        // 16th player should be blocked by MAX_SQUAD_SIZE (15)
        $component
            ->set('unverifiedName', 'Extra Player 16')
            ->set('unverifiedAge', 25)
            ->set('unverifiedPlayingRole', 'Bowler')
            ->call('addUnverifiedPlayer');

        $this->assertEquals(15, LocalTeamMember::where('local_team_id', $team->id)->where('status', 'active')->count());
        $this->assertDatabaseMissing('local_team_members', ['player_name' => 'Extra Player 16']);
    }

    public function test_team_creation_assigns_admin_without_captain_by_default_and_admin_can_assign_anyone_as_captain(): void
    {
        $admin = User::factory()->create(['name' => 'Team Creator']);
        $player = User::factory()->create(['name' => 'Squad Star', 'captain_username' => 'squad_star']);

        $this->actingAs($admin);

        Livewire::test(LocalTeamCreate::class)
            ->set('name', 'Royal Challengers Local')
            ->call('createTeam')
            ->assertHasNoErrors();

        $team = LocalTeam::where('name', 'Royal Challengers Local')->firstOrFail();

        $this->assertSame($admin->id, (int) $team->admin_user_id);
        $this->assertNull($team->captain_user_id);
        $this->assertSame(0, (int) $team->matches_played);
        $this->assertSame(0, (int) $team->matches_won);
        $this->assertSame(0, (int) $team->matches_lost);

        $adminMember = LocalTeamMember::where('local_team_id', $team->id)
            ->where('user_id', $admin->id)
            ->firstOrFail();
        $this->assertTrue($adminMember->is_admin);
        $this->assertSame('player', $adminMember->role_in_team);

        // Admin (not captain) can add a registered player and assign them as captain
        $teamShow = Livewire::test(LocalTeamShow::class, ['slug' => $team->slug])
            ->set('playerSearch', 'squad_star')
            ->call('searchRegisteredPlayer')
            ->set('registeredAge', 24)
            ->call('addRegisteredPlayer')
            ->assertHasNoErrors();

        $playerMember = LocalTeamMember::where('local_team_id', $team->id)
            ->where('user_id', $player->id)
            ->firstOrFail();

        $teamShow->call('transferCaptain', $playerMember->id);

        $team->refresh();
        $playerMember->refresh();

        $this->assertSame($player->id, (int) $team->captain_user_id);
        $this->assertSame('captain', $playerMember->role_in_team);

        // Admin can also assign themselves as captain
        $teamShow->call('transferCaptain', $adminMember->id);

        $team->refresh();
        $adminMember->refresh();
        $playerMember->refresh();

        $this->assertSame($admin->id, (int) $team->captain_user_id);
        $this->assertSame('captain', $adminMember->role_in_team);
        $this->assertSame('player', $playerMember->role_in_team);
    }

    public function test_player_profile_displays_team_card_with_stats_and_link_to_squad(): void
    {
        $admin = User::factory()->create(['captain_username' => 'profile_admin']);
        $team = LocalTeam::create([
            'name' => 'Metro Kings',
            'slug' => 'metro-kings',
            'admin_user_id' => $admin->id,
            'created_by_user_id' => $admin->id,
            'matches_played' => 12,
            'matches_won' => 8,
            'matches_lost' => 4,
            'team_token' => 'metro-token-1',
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $admin->id,
            'player_name' => $admin->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'is_admin' => true,
            'status' => 'active',
        ]);

        Livewire::test(LocalPlayerShow::class, ['identifier' => 'profile_admin'])
            ->assertSee('Metro Kings')
            ->assertSee('Played')
            ->assertSee('12')
            ->assertSee('Won')
            ->assertSee('8')
            ->assertSee('Lost')
            ->assertSee('4')
            ->assertSee(route('local-cricket.teams.show', 'metro-kings'));

        $this->actingAs($admin);

        Livewire::test(UserCricketProfile::class)
            ->assertSee('Metro Kings')
            ->assertSee('12')
            ->assertSee('8')
            ->assertSee('4')
            ->assertSee(route('local-cricket.teams.show', 'metro-kings'));
    }

    public function test_search_registered_player_by_phone_number(): void
    {
        $admin = User::factory()->create();
        $player = User::factory()->create([
            'name' => 'Phone Player',
            'whatsapp_number' => '9876543210',
        ]);

        $team = LocalTeam::create([
            'name' => 'Phone Strikers',
            'slug' => 'phone-strikers',
            'admin_user_id' => $admin->id,
            'created_by_user_id' => $admin->id,
            'team_token' => 'phone-token-1',
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $admin->id,
            'player_name' => $admin->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'is_admin' => true,
            'status' => 'active',
        ]);

        $this->actingAs($admin);

        Livewire::test(LocalTeamShow::class, ['slug' => $team->slug])
            ->set('playerSearch', '+91 9876543210')
            ->call('searchRegisteredPlayer')
            ->assertSet('searchError', '')
            ->assertSee('Phone Player')
            ->set('registeredAge', 23)
            ->call('addRegisteredPlayer')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('local_team_members', [
            'local_team_id' => $team->id,
            'user_id' => $player->id,
            'is_verified' => true,
        ]);

        Livewire::test(LocalTeamShow::class, ['slug' => $team->slug])
            ->set('playerSearch', '9999988888')
            ->call('searchRegisteredPlayer')
            ->assertSee('Not found in our records. Create a new profile.')
            ->assertSet('unverifiedContactNumber', '9999988888');
    }
}
