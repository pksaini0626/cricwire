<?php

namespace Tests\Feature;

use App\Livewire\Pages\LocalCricketLanding;
use App\Livewire\Pages\LocalPlayerShow;
use App\Models\ContactRequest;
use App\Models\HelpQuery;
use App\Models\LocalTeam;
use App\Models\PlayerRating;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class LocalCricketRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_opens_local_cricket_with_200_and_seo_and_text_links(): void
    {
        $response = $this->get('/local-cricket');

        $response->assertStatus(200);
        $response->assertSee('Local Cricket Matches, Teams, Players &amp; Tournaments Near You | CricWire', false);
        $response->assertSee('Find local cricket matches, players and tournaments near you. Create your player profile and team, challenge local teams, organise tournaments and follow live local scores on CricWire.');
        $response->assertSee('Local Cricket Matches, Teams &amp; Tournaments Near You', false);
        $response->assertSee('hero-local-cricket.webp');
        $response->assertSee('Join CricWire');
        $response->assertSee('Login');
        $response->assertDontSee('Welcome back,');
        $response->assertSee('<link rel="canonical" href="' . url('/local-cricket') . '">', false);

        // Exactly one H1
        $h1Count = preg_match_all('/<h1\b/i', $response->getContent());
        $this->assertSame(1, $h1Count);
    }

    public function test_logged_in_user_stays_on_local_cricket_and_sees_personal_hub(): void
    {
        $user = User::factory()->create(['name' => 'Rahul Sharma']);

        $response = $this->actingAs($user)->get('/local-cricket');

        $response->assertStatus(200);
        $response->assertSee('Welcome back,');
        $response->assertSee('Rahul Sharma');
        $response->assertSee('Notifications');
        $response->assertSee('Logout');
    }

    public function test_old_dashboard_redirects_to_local_cricket_preserving_query_string(): void
    {
        $response = $this->get('/local-cricket/dashboard?tab=upcoming');

        $response->assertStatus(302);
        $response->assertRedirect(route('local-cricket.landing') . '?tab=upcoming');
    }

    public function test_guest_can_view_players_directory_and_team_detail_without_login(): void
    {
        $player = User::factory()->create([
            'name' => 'Virat Local',
            'captain_username' => 'virat_local',
            'playing_role' => 'batsman',
            'state' => 'Delhi',
            'city' => 'New Delhi',
            'hide_district' => true,
        ]);

        $team = LocalTeam::create([
            'created_by' => $player->id,
            'created_by_user_id' => $player->id,
            'name' => 'Delhi Strikers',
            'slug' => 'delhi-strikers',
            'team_token' => 'tok123456',
            'city' => 'Gurugram',
            'state' => 'Haryana',
        ]);

        $this->get('/local-cricket/players')->assertStatus(200)->assertSee('Virat Local');

        // hide_district must hide New Delhi from public profile HTML
        $profileRes = $this->get('/local-cricket/player/virat_local');
        $profileRes->assertStatus(200)
            ->assertSee('Virat Local')
            ->assertSee('Delhi')
            ->assertDontSee('New Delhi');

        $this->get('/local-cricket/team/delhi-strikers')
            ->assertStatus(200)
            ->assertSee('Delhi Strikers');
    }

    public function test_player_rating_create_update_and_self_rating_block(): void
    {
        $rater = User::factory()->create();
        $target = User::factory()->create(['captain_username' => 'rated_player']);

        // Self rating blocked
        Livewire::actingAs($target)
            ->test(LocalPlayerShow::class, ['identifier' => 'rated_player'])
            ->set('ratingScore', 5)
            ->call('submitRating')
            ->assertSee('You cannot rate your own profile.');

        $this->assertDatabaseCount('player_ratings', 0);

        // Create rating
        Livewire::actingAs($rater)
            ->test(LocalPlayerShow::class, ['identifier' => 'rated_player'])
            ->set('ratingScore', 4)
            ->set('ratingReview', 'Great bowler')
            ->call('submitRating');

        $this->assertDatabaseHas('player_ratings', [
            'rater_id' => $rater->id,
            'rated_user_id' => $target->id,
            'rating' => 4,
            'review' => 'Great bowler',
        ]);

        // Update same pair (no duplicate)
        Livewire::actingAs($rater)
            ->test(LocalPlayerShow::class, ['identifier' => 'rated_player'])
            ->set('ratingScore', 5)
            ->set('ratingReview', 'Updated review')
            ->call('submitRating');

        $this->assertDatabaseCount('player_ratings', 1);
        $this->assertDatabaseHas('player_ratings', [
            'rater_id' => $rater->id,
            'rated_user_id' => $target->id,
            'rating' => 5,
            'review' => 'Updated review',
        ]);
    }

    public function test_contact_request_privacy_accept_and_revoke_flow(): void
    {
        Mail::fake();

        $requester = User::factory()->create(['name' => 'Amit Captain']);
        $receiver = User::factory()->create([
            'name' => 'Suresh Bowler',
            'captain_username' => 'suresh_b',
            'whatsapp_number' => '9876543210',
        ]);

        // Before acceptance: phone number MUST NOT exist in HTML or Livewire payload
        $guestRes = $this->get('/local-cricket/player/suresh_b');
        $guestRes->assertStatus(200)->assertDontSee('9876543210');

        $authRes = $this->actingAs($requester)->get('/local-cricket/player/suresh_b');
        $authRes->assertStatus(200)->assertDontSee('9876543210');

        // Send request
        Livewire::actingAs($requester)
            ->test(LocalPlayerShow::class, ['identifier' => 'suresh_b'])
            ->set('contactNote', 'Need a bowler for Sunday match')
            ->call('requestContactInfo')
            ->assertDontSee('9876543210');

        $this->assertDatabaseHas('contact_requests', [
            'requester_id' => $requester->id,
            'receiver_id' => $receiver->id,
            'status' => ContactRequest::STATUS_PENDING,
        ]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $receiver->id,
            'type' => 'contact_request',
        ]);

        $req = ContactRequest::first();

        // Receiver accepts
        Livewire::actingAs($receiver)
            ->test(LocalPlayerShow::class, ['identifier' => 'suresh_b'])
            ->call('respondContactRequest', $req->id, 'accept');

        // Now requester sees the number
        $this->actingAs($requester)
            ->get('/local-cricket/player/suresh_b')
            ->assertStatus(200)
            ->assertSee('9876543210');

        // Receiver revokes
        Livewire::actingAs($receiver)
            ->test(LocalPlayerShow::class, ['identifier' => 'suresh_b'])
            ->call('respondContactRequest', $req->id, 'revoke');

        // Number hidden again
        $this->actingAs($requester)
            ->get('/local-cricket/player/suresh_b')
            ->assertStatus(200)
            ->assertDontSee('9876543210');
    }

    public function test_help_query_submission_saves_to_database(): void
    {
        Livewire::test(LocalCricketLanding::class)
            ->set('helpName', 'Ravi Kumar')
            ->set('helpContact', 'ravi@example.com')
            ->set('helpCategory', 'tournament')
            ->set('helpMessage', 'Need help setting up a 16-team tennis ball tournament.')
            ->call('submitHelpQuery')
            ->assertSee('Thank you! Your query has been received');

        $this->assertDatabaseHas('help_queries', [
            'name' => 'Ravi Kumar',
            'contact' => 'ravi@example.com',
            'category' => 'tournament',
            'status' => HelpQuery::STATUS_NEW,
        ]);
    }

    public function test_recent_match_card_shows_total_runs_and_result_and_match_detail_shows_overview(): void
    {
        $teamA = LocalTeam::create([
            'name' => 'Ravi Warriors',
            'slug' => 'ravi-warriors',
            'team_token' => 'rw1234',
        ]);
        $teamB = LocalTeam::create([
            'name' => 'Prashant Strikers',
            'slug' => 'prashant-strikers',
            'team_token' => 'ps1234',
        ]);

        $match = \App\Models\LocalMatch::create([
            'source_type' => \App\Models\LocalMatch::SOURCE_CHALLENGE,
            'source_id' => 1,
            'public_id' => '54120',
            'slug' => 'ravi-warriors-vs-prashant-strikers',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'ground_name' => 'Wankhede Practice Ground',
            'city' => 'Mumbai City',
            'state' => 'Maharashtra',
            'ball_type' => 'leather',
            'overs' => 10,
            'players_per_side' => 11,
            'status' => \App\Models\LocalMatch::STATUS_COMPLETED,
            'winner_team_id' => $teamB->id,
            'margin_type' => 'wickets',
            'margin_value' => 10,
            'ended_at' => now(),
        ]);

        \App\Models\LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 1,
            'batting_team_id' => $teamA->id,
            'bowling_team_id' => $teamB->id,
            'total_runs' => 12,
            'wickets' => 1,
            'legal_balls' => 6,
            'status' => 'completed',
        ]);

        \App\Models\LocalInning::create([
            'local_match_id' => $match->id,
            'innings_number' => 2,
            'batting_team_id' => $teamB->id,
            'bowling_team_id' => $teamA->id,
            'total_runs' => 14,
            'wickets' => 0,
            'legal_balls' => 3,
            'target_runs' => 13,
            'status' => 'completed',
        ]);

        // On /local-cricket recent tab: shows 12/1 (1.0), 14/0 (0.3), and result text
        Livewire::test(LocalCricketLanding::class)
            ->call('setMatchTab', 'recent')
            ->assertSee('12/1')
            ->assertSee('14/0')
            ->assertSee('Prashant Strikers won the match by 10 wickets')
            ->assertDontSee('Wankhede Practice Ground');

        // On match detail page: readable back link, result text, no Man of the Match label when not announced
        $detailRes = $this->get($match->canonicalUrl());
        $detailRes->assertStatus(200)
            ->assertSee('Back to Local Cricket')
            ->assertDontSee('â†')
            ->assertSee('Prashant Strikers won the match by 10 wickets')
            ->assertDontSee('Man of the Match:');
    }
}
