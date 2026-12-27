<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ProfileCompletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class QuickCreateAndProfileCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_quick_create_stores_intended_url_and_redirects_to_login(): void
    {
        $response = $this->get(route('local-cricket.quick-create', ['type' => 'tournament']));

        $response->assertRedirect(route('google.redirect'));
        $this->assertSame(
            route('local-cricket.tournaments.create', [], false),
            session('local_cricket_intended_url')
        );
    }

    public function test_quick_create_invalid_type_returns_404(): void
    {
        $this->get('/local-cricket/quick-create/invalid')->assertNotFound();
    }

    public function test_logged_in_user_goes_straight_to_creation_route(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('local-cricket.quick-create', ['type' => 'match']))
            ->assertRedirect(route('local-cricket.matches.create', [], false));

        $this->actingAs($user)
            ->get(route('local-cricket.quick-create', ['type' => 'team']))
            ->assertRedirect(route('local-cricket.teams.create', [], false));

        $this->actingAs($user)
            ->get(route('local-cricket.quick-create', ['type' => 'tournament']))
            ->assertRedirect(route('local-cricket.tournaments.create', [], false));
    }

    public function test_blocked_user_quick_create_redirects_to_landing_and_clears_intended(): void
    {
        $user = User::factory()->create([
            'is_local_blocked' => true,
            'local_blocked_reason' => 'Spam',
        ]);

        $response = $this->withSession([
            'local_cricket_intended_url' => route('local-cricket.teams.create', [], false),
        ])
            ->actingAs($user)
            ->get(route('local-cricket.quick-create', ['type' => 'team']));

        $response->assertRedirect(route('local-cricket.landing'));
        $response->assertSessionHas('error');
        $this->assertNull(session('local_cricket_intended_url'));
    }

    public function test_login_callback_redirects_to_intended_creation_page_and_clears_session(): void
    {
        $user = User::factory()->create([
            'email' => 'player@example.com',
            'google_id' => 'google-123',
        ]);

        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-123');
        $socialiteUser->shouldReceive('getEmail')->andReturn('player@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn($user->name);
        $socialiteUser->shouldReceive('getNickname')->andReturn(null);
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $target = route('local-cricket.tournaments.create', [], false);

        $response = $this->withSession(['local_cricket_intended_url' => $target])
            ->get(route('google.callback'));

        $response->assertRedirect($target);
        $this->assertNull(session('local_cricket_intended_url'));
    }

    public function test_registration_callback_redirects_to_intended_creation_page_and_clears_session(): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn('google-new-999');
        $socialiteUser->shouldReceive('getEmail')->andReturn('newplayer@example.com');
        $socialiteUser->shouldReceive('getName')->andReturn('New Player');
        $socialiteUser->shouldReceive('getNickname')->andReturn(null);
        $socialiteUser->shouldReceive('getAvatar')->andReturn(null);

        Socialite::shouldReceive('driver')->with('google')->andReturnSelf();
        Socialite::shouldReceive('user')->andReturn($socialiteUser);

        $target = route('local-cricket.teams.create', [], false);

        $response = $this->withSession(['local_cricket_intended_url' => $target])
            ->get(route('google.callback'));

        $response->assertRedirect($target);
        $this->assertNull(session('local_cricket_intended_url'));
        $this->assertDatabaseHas('users', ['email' => 'newplayer@example.com']);
    }

    public function test_default_avatar_does_not_count_toward_profile_completion(): void
    {
        $service = new ProfileCompletionService();

        $user = new User([
            'avatar' => 'images/default-avatar.png',
            'captain_username' => 'kohli_fan',
            'playing_role' => 'batsman',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'whatsapp_number' => '9876543210',
            'age' => 25,
            'batting_style' => 'right_handed_bat',
        ]);

        $result = $service->calculate($user);
        $this->assertFalse($result['is_complete']);
        $this->assertSame(6, $result['completed']);
        $this->assertSame(7, $result['total']);
        $this->assertSame('Add your profile photo', $result['next_missing']);
    }

    public function test_complete_profile_is_100_percent_without_social_links(): void
    {
        $service = new ProfileCompletionService();

        $user = new User([
            'avatar' => 'avatars/custom.jpg',
            'captain_username' => 'rohit_45',
            'playing_role' => 'batsman',
            'state' => 'Maharashtra',
            'city' => 'Mumbai',
            'whatsapp_number' => '9876543210',
            'age' => 28,
            'batting_style' => 'right_handed_bat',
        ]);

        $result = $service->calculate($user);
        $this->assertTrue($result['is_complete']);
        $this->assertSame(100, $result['percentage']);
        $this->assertNull($result['next_missing']);
    }
}
