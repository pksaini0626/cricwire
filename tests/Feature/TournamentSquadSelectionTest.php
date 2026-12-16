<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalTournamentShow;
use App\Mail\TournamentJoinRequestMail;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentSquadSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name = 'User', string $email = null): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email ?? strtolower(str_replace(' ', '.', $name)) . '@example.com',
        ]);
    }

    private function createTournament(User $organiser, int $playersPerSide = 7): LocalTournament
    {
        return LocalTournament::create([
            'organizer_id' => $organiser->id,
            'name' => 'Test Cup ' . $playersPerSide . 'v' . $playersPerSide,
            'slug' => 'test-cup-' . uniqid(),
            'category' => 'open',
            'ball_type' => 'tennis',
            'match_type' => 'limited_overs',
            'pitch_type' => 'turf',
            'players_per_side' => $playersPerSide,
            'max_overs' => 10,
            'status' => 'upcoming',
        ]);
    }

    private function createTeamWithPlayers(User $captain, int $playerCount): LocalTeam
    {
        $team = LocalTeam::create([
            'name' => 'Team ' . uniqid(),
            'slug' => 'team-' . uniqid(),
            'team_token' => 'tok_' . uniqid(),
            'captain_user_id' => $captain->id,
            'created_by_user_id' => $captain->id,
            'created_by' => $captain->id,
        ]);

        for ($i = 1; $i <= $playerCount; $i++) {
            LocalTeamMember::create([
                'local_team_id' => $team->id,
                'player_name' => "Player {$i}",
                'playing_role' => 'batsman',
                'status' => 'active',
            ]);
        }

        return $team->load('members');
    }

    public function test_15_player_team_selects_7_for_7v7_and_main_squad_remains_15(): void
    {
        Mail::fake();

        $organiser = $this->createUser('Organiser');
        $captain = $this->createUser('Captain');
        $tournament = $this->createTournament($organiser, 7);
        $team = $this->createTeamWithPlayers($captain, 15);
        $selectedIds = $team->members->take(7)->pluck('id')->all();

        $component = Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('openEnterTeamPanel')
            ->set('entry_team_id', $team->id)
            ->set('captain_contact_number', '9876543210');

        foreach ($selectedIds as $id) {
            $component->call('togglePlayerSelection', $id);
        }

        $component->call('submitJoinRequest')
            ->assertHasNoErrors();

        $this->assertEquals(15, $team->fresh()->members()->count());

        $request = LocalTournamentJoinRequest::where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $team->id)
            ->first();

        $this->assertNotNull($request);
        $this->assertEquals('pending', $request->status);
        $this->assertCount(7, $request->selected_player_ids);

        Mail::assertSent(TournamentJoinRequestMail::class, function ($mail) {
            return count($mail->selectedPlayerNames) === 7;
        });
    }

    public function test_7_player_team_auto_selects_all_7_for_7v7(): void
    {
        Mail::fake();

        $organiser = $this->createUser('Organiser');
        $captain = $this->createUser('Captain');
        $tournament = $this->createTournament($organiser, 7);
        $team = $this->createTeamWithPlayers($captain, 7);

        Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('openEnterTeamPanel')
            ->set('entry_team_id', $team->id)
            ->assertCount('selected_player_ids', 7)
            ->set('captain_contact_number', '9876543210')
            ->call('submitJoinRequest')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('local_tournament_join_requests', [
            'local_tournament_id' => $tournament->id,
            'local_team_id' => $team->id,
            'status' => 'pending',
        ]);
    }

    public function test_6_player_team_blocked_for_11v11_with_add_5_more_players_message(): void
    {
        $organiser = $this->createUser('Organiser');
        $captain = $this->createUser('Captain');
        $tournament = $this->createTournament($organiser, 11);
        $team = $this->createTeamWithPlayers($captain, 6);

        Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('openEnterTeamPanel')
            ->set('entry_team_id', $team->id)
            ->assertSee('Your team has 6 players. This tournament needs 11 players. Add 5 more players to become eligible.');
    }

    public function test_captain_blocked_from_selecting_8th_player_in_7v7(): void
    {
        $organiser = $this->createUser('Organiser');
        $captain = $this->createUser('Captain');
        $tournament = $this->createTournament($organiser, 7);
        $team = $this->createTeamWithPlayers($captain, 15);
        $first8 = $team->members->take(8)->pluck('id')->all();

        $component = Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('openEnterTeamPanel')
            ->set('entry_team_id', $team->id);

        foreach (array_slice($first8, 0, 7) as $id) {
            $component->call('togglePlayerSelection', $id);
        }

        $component->call('togglePlayerSelection', $first8[7])
            ->assertCount('selected_player_ids', 7)
            ->assertSet('squad_selection_error', 'Only 7 players allowed for this tournament');
    }

    public function test_edit_selection_while_pending_updates_without_duplicating_and_locks_after_accept(): void
    {
        Mail::fake();

        $organiser = $this->createUser('Organiser');
        $captain = $this->createUser('Captain');
        $tournament = $this->createTournament($organiser, 7);
        $team = $this->createTeamWithPlayers($captain, 15);
        $first7 = $team->members->take(7)->pluck('id')->all();
        $last7 = $team->members->slice(8, 7)->pluck('id')->all();

        $request = LocalTournamentJoinRequest::create([
            'local_tournament_id' => $tournament->id,
            'local_team_id' => $team->id,
            'user_id' => $captain->id,
            'captain_contact_number' => '9876543210',
            'selected_player_ids' => $first7,
            'status' => 'pending',
        ]);

        // Edit while pending
        Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('startEditJoinRequest', $request->id)
            ->set('selected_player_ids', $last7)
            ->call('submitJoinRequest')
            ->assertHasNoErrors();

        $this->assertEquals(1, LocalTournamentJoinRequest::count());
        $this->assertEquals($last7, $request->fresh()->selected_player_ids);

        // Organiser accepts
        Livewire::actingAs($organiser)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('acceptJoinRequest', $request->id);

        $this->assertEquals('accepted', $request->fresh()->status);

        // Captain cannot edit after accept
        Livewire::actingAs($captain)
            ->test(LocalTournamentShow::class, ['slug' => $tournament->slug])
            ->call('startEditJoinRequest', $request->id)
            ->assertSet('squad_selection_error', 'Selection is locked after organiser acceptance. Contact the organiser manually to make changes.');
    }
}
