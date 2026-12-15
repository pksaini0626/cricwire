<?php

namespace Tests\Feature;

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
            'created_by_user_id' => $captain->id,
            'team_token' => 'test-token-123',
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $captain->id,
            'player_name' => $captain->name,
            'is_verified' => true,
            'role_in_team' => 'captain',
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
}
