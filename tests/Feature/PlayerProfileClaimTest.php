<?php

namespace Tests\Feature;

use App\Livewire\Components\UserCricketProfile;
use App\Livewire\Pages\LocalPlayerClaim;
use App\Livewire\Pages\LocalTeamShow;
use App\Models\City;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\State;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerProfileClaimTest extends TestCase
{
    use RefreshDatabase;

    private function createTeamWithAdmin(): array
    {
        $admin = User::factory()->create([
            'name' => 'Team Admin',
            'phone_verified_at' => now(),
        ]);

        $team = LocalTeam::create([
            'created_by' => $admin->id,
            'created_by_user_id' => $admin->id,
            'admin_user_id' => $admin->id,
            'captain_user_id' => $admin->id,
            'name' => 'Local Challengers',
            'slug' => 'local-challengers-' . Str::random(5),
            'team_token' => Str::random(16),
        ]);

        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $admin->id,
            'player_name' => $admin->name,
            'is_verified' => true,
            'is_admin' => true,
            'role_in_team' => 'captain',
            'status' => 'active',
        ]);

        return [$admin, $team];
    }

    public function test_admin_creates_player_with_contact_and_gets_whatsapp_invite(): void
    {
        [$admin, $team] = $this->createTeamWithAdmin();

        Livewire::actingAs($admin)
            ->test(LocalTeamShow::class, ['slug' => $team->slug])
            ->set('unverifiedName', 'Rohit Local')
            ->set('unverifiedAge', 24)
            ->set('unverifiedPlayingRole', 'Batsman')
            ->set('unverifiedEmail', 'rohit@example.com')
            ->set('unverifiedContactNumber', '9876543210')
            ->call('addUnverifiedPlayer')
            ->assertHasNoErrors()
            ->assertSee('Share invite on WhatsApp');

        $member = LocalTeamMember::where('local_team_id', $team->id)
            ->where('player_name', 'Rohit Local')
            ->firstOrFail();

        $this->assertSame('rohit@example.com', $member->email);
        $this->assertSame('9876543210', $member->contact_number);
        $this->assertNotNull($member->invite_token);
        $this->assertNotNull($member->invite_token_expires_at);
        $this->assertTrue($member->invite_token_expires_at->isFuture());
        $this->assertNull($member->invite_token_used_at);
    }

    public function test_invite_link_claim_links_user_marks_token_used_and_notifies_admin(): void
    {
        [$admin, $team] = $this->createTeamWithAdmin();
        $playerUser = User::factory()->create(['name' => 'Claiming Player']);

        $token = Str::random(32);
        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => null,
            'player_name' => 'Virat Local',
            'is_verified' => false,
            'role_in_team' => 'player',
            'age' => 25,
            'contact_number' => '9123456780',
            'invite_token' => $token,
            'invite_token_expires_at' => now()->addDays(7),
            'status' => 'active',
        ]);

        Livewire::actingAs($playerUser)
            ->test(LocalPlayerClaim::class, ['token' => $token])
            ->assertSet('state', 'claimed')
            ->assertSee('Profile Claimed');

        $member->refresh();
        $this->assertSame($playerUser->id, $member->user_id);
        $this->assertSame('invite_link', $member->claimed_via);
        $this->assertNotNull($member->claimed_at);
        $this->assertNotNull($member->invite_token_used_at);

        $this->assertTrue(
            UserNotification::where('user_id', $admin->id)
                ->where('type', UserNotification::TYPE_PLAYER_PROFILE_CLAIMED)
                ->exists()
        );
    }

    public function test_expired_invite_link_shows_exact_message(): void
    {
        [, $team] = $this->createTeamWithAdmin();
        $playerUser = User::factory()->create();

        $token = Str::random(32);
        LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => null,
            'player_name' => 'Expired Player',
            'is_verified' => false,
            'role_in_team' => 'player',
            'age' => 22,
            'contact_number' => '9000000001',
            'invite_token' => $token,
            'invite_token_expires_at' => now()->subMinute(),
            'status' => 'active',
        ]);

        Livewire::actingAs($playerUser)
            ->test(LocalPlayerClaim::class, ['token' => $token])
            ->assertSet('state', 'expired')
            ->assertSee('This invite link has expired. Please ask your team admin for a new link.');
    }

    public function test_reused_invite_link_is_blocked(): void
    {
        [, $team] = $this->createTeamWithAdmin();
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $token = Str::random(32);
        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => null,
            'player_name' => 'Single Use Player',
            'is_verified' => false,
            'role_in_team' => 'player',
            'age' => 23,
            'contact_number' => '9000000002',
            'invite_token' => $token,
            'invite_token_expires_at' => now()->addDays(7),
            'status' => 'active',
        ]);

        Livewire::actingAs($firstUser)
            ->test(LocalPlayerClaim::class, ['token' => $token])
            ->assertSet('state', 'claimed');

        Livewire::actingAs($secondUser)
            ->test(LocalPlayerClaim::class, ['token' => $token])
            ->assertSet('state', 'used');

        $this->assertSame($firstUser->id, $member->fresh()->user_id);
    }

    public function test_number_match_claim_sets_status_claimed_unverified_and_notifies_admin(): void
    {
        [$admin, $team] = $this->createTeamWithAdmin();
        $state = State::create(['name' => 'Maharashtra', 'code' => 'MH']);
        $city = City::create(['state_id' => $state->id, 'name' => 'Mumbai']);

        $user = User::factory()->create([
            'name' => 'Matched Player',
            'captain_username' => 'matched_p1',
            'state' => $state->name,
            'city' => $city->name,
            'state_id' => $state->id,
            'city_id' => $city->id,
            'age' => 26,
            'whatsapp_number' => '9988776655',
            'whatsapp_visibility' => 'hide',
        ]);

        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => null,
            'player_name' => 'Matched Local',
            'is_verified' => false,
            'role_in_team' => 'player',
            'age' => 26,
            'contact_number' => '9988776655',
            'status' => 'active',
        ]);

        Livewire::actingAs($user)
            ->test(UserCricketProfile::class)
            ->assertSee('Claim this profile')
            ->call('claimMatchingProfile', $member->id);

        $member->refresh();
        $this->assertSame($user->id, $member->user_id);
        $this->assertSame('number_match', $member->claimed_via);
        $this->assertSame('claimed_unverified', $member->status);
        $this->assertNotNull($member->claimed_at);

        $this->assertTrue(
            UserNotification::where('user_id', $admin->id)
                ->where('type', UserNotification::TYPE_PLAYER_PROFILE_CLAIMED)
                ->exists()
        );
    }

    public function test_duplicate_contact_number_is_blocked(): void
    {
        $state = State::create(['name' => 'Karnataka', 'code' => 'KA']);
        $city = City::create(['state_id' => $state->id, 'name' => 'Bengaluru']);

        User::factory()->create([
            'whatsapp_number' => '9111222333',
        ]);

        $secondUser = User::factory()->create([
            'captain_username' => 'second_user',
            'state' => $state->name,
            'city' => $city->name,
            'state_id' => $state->id,
            'city_id' => $city->id,
            'age' => 24,
        ]);

        Livewire::actingAs($secondUser)
            ->test(UserCricketProfile::class)
            ->set('whatsappNumber', '9111222333')
            ->call('saveProfile')
            ->assertHasErrors(['whatsappNumber']);
    }

    public function test_unverified_player_cannot_be_made_captain_or_vice_captain(): void
    {
        [$admin, $team] = $this->createTeamWithAdmin();
        $unverifiedUser = User::factory()->create([
            'name' => 'No OTP User',
            'phone_verified_at' => null,
        ]);

        $member = LocalTeamMember::create([
            'local_team_id' => $team->id,
            'user_id' => $unverifiedUser->id,
            'player_name' => $unverifiedUser->name,
            'is_verified' => true,
            'role_in_team' => 'player',
            'status' => 'active',
        ]);

        Livewire::actingAs($admin)
            ->test(LocalTeamShow::class, ['slug' => $team->slug])
            ->call('makeViceCaptain', $member->id)
            ->call('transferCaptain', $member->id);

        $member->refresh();
        $team->refresh();

        $this->assertSame('player', $member->role_in_team);
        $this->assertSame($admin->id, $team->captain_user_id);
        $this->assertNull($team->vice_captain_user_id);
    }
}
