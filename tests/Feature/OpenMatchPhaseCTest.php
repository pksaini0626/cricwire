<?php

namespace Tests\Feature;

use App\Livewire\Pages\HomeLiveScores;
use App\Models\LocalTeam;
use App\Models\TeamChallenge;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OpenMatchPhaseCTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeam(User $creator, string $name, string $city = 'New Delhi', string $state = 'Delhi'): LocalTeam
    {
        return LocalTeam::create([
            'created_by' => $creator->id,
            'created_by_user_id' => $creator->id,
            'admin_user_id' => $creator->id,
            'captain_user_id' => $creator->id,
            'name' => $name,
            'slug' => str($name)->slug() . '-' . rand(100, 999),
            'city' => $city,
            'state' => $state,
        ]);
    }

    private function makeOpenMatch(User $creator, LocalTeam $team, array $overrides = []): TeamChallenge
    {
        return TeamChallenge::create(array_merge([
            'challenger_team_id' => $team->id,
            'created_by_user_id' => $creator->id,
            'mode' => TeamChallenge::MODE_OPEN,
            'status' => TeamChallenge::STATUS_OPEN,
            'target_state' => 'Delhi',
            'target_district' => 'New Delhi',
            'match_date' => '2027-01-10',
            'start_time' => '11:00',
            'match_type' => 'limited_overs',
            'overs' => 15,
            'players_per_side' => 11,
            'ball_type' => 'tennis',
            'ground_choice' => TeamChallenge::GROUND_WE_HAVE,
            'ground_name' => 'Test Ground',
            'match_fee' => null,
            'prize' => null,
            'challenger_contact_name' => $creator->name,
            'challenger_contact_number' => '',
            'expires_at' => Carbon::parse('2027-01-09 11:00:00', config('app.timezone')),
        ], $overrides));
    }

    public function test_empty_state_banner_shows_when_no_live_open_matches_exist(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        Livewire::test(HomeLiveScores::class)
            ->assertSee('Teams Available for Challenge')
            ->assertSee('No open matches near you yet. Create an Open Match and find your opponent.')
            ->assertSee('Create Open Match');

        Carbon::setTestNow();
    }

    public function test_expired_accepted_cancelled_and_own_open_matches_do_not_show(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $viewer = User::factory()->create(['city' => 'New Delhi', 'state' => 'Delhi']);
        $viewerTeam = $this->makeTeam($viewer, 'Viewer Own XI');
        $other = User::factory()->create();
        $otherTeam1 = $this->makeTeam($other, 'Accepted XI');
        $otherTeam2 = $this->makeTeam($other, 'Cancelled XI');
        $otherTeam3 = $this->makeTeam($other, 'Expired XI');
        $otherTeam4 = $this->makeTeam($other, 'Live Valid XI');

        // Own match
        $this->makeOpenMatch($viewer, $viewerTeam, ['match_date' => '2027-01-05']);
        // Accepted
        $this->makeOpenMatch($other, $otherTeam1, ['status' => TeamChallenge::STATUS_ACCEPTED, 'match_date' => '2027-01-06']);
        // Cancelled
        $this->makeOpenMatch($other, $otherTeam2, ['status' => TeamChallenge::STATUS_CANCELLED, 'match_date' => '2027-01-07']);
        // Expired by time
        $this->makeOpenMatch($other, $otherTeam3, [
            'status' => TeamChallenge::STATUS_OPEN,
            'match_date' => '2026-12-29',
            'expires_at' => Carbon::parse('2026-12-28 09:00:00', config('app.timezone')),
        ]);
        // Live valid
        $live = $this->makeOpenMatch($other, $otherTeam4, ['match_date' => '2027-01-08']);

        $component = Livewire::actingAs($viewer)
            ->test(HomeLiveScores::class)
            ->assertSee('Live Valid XI')
            ->assertDontSee('Accepted XI')
            ->assertDontSee('Cancelled XI')
            ->assertDontSee('Fee:')
            ->assertDontSee('Prize:');

        $carousel = $component->viewData('openMatchCarousel');
        $this->assertSame([$live->id], $carousel->pluck('id')->all());

        // Guest sees the section and public link works
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Teams Available for Challenge')
            ->assertSee('Live Valid XI')
            ->assertSee(route('local-cricket.challenges.show', $live->id));

        Carbon::setTestNow();
    }

    public function test_max_7_cards_and_only_1_card_per_team_and_location_sorting(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 10:00:00', config('app.timezone')));

        $viewer = User::factory()->create(['city' => 'New Delhi', 'state' => 'Delhi']);
        $host = User::factory()->create();

        // Same team with 2 live matches -> only nearest date (2027-01-05) should appear
        $multiTeam = $this->makeTeam($host, 'Multi Match XI', 'New Delhi', 'Delhi');
        $this->makeOpenMatch($host, $multiTeam, [
            'match_date' => '2027-01-20',
            'ground_name' => 'Later Ground',
            'target_district' => 'New Delhi',
            'target_state' => 'Delhi',
        ]);
        $nearest = $this->makeOpenMatch($host, $multiTeam, [
            'match_date' => '2027-01-05',
            'ground_name' => 'Nearest Ground',
            'target_district' => 'New Delhi',
            'target_state' => 'Delhi',
        ]);

        // Same state, different city
        $stateTeam = $this->makeTeam($host, 'Dwarka State XI', 'Dwarka', 'Delhi');
        $stateMatch = $this->makeOpenMatch($host, $stateTeam, [
            'match_date' => '2027-01-02',
            'target_district' => 'Dwarka',
            'target_state' => 'Delhi',
        ]);

        // Other state fallback (earlier date, should still come AFTER same city and same state!)
        $otherStateTeam = $this->makeTeam($host, 'Mumbai Fallback XI', 'Mumbai', 'Maharashtra');
        $fallbackMatch = $this->makeOpenMatch($host, $otherStateTeam, [
            'match_date' => '2027-01-01',
            'target_district' => 'Mumbai',
            'target_state' => 'Maharashtra',
        ]);

        // Create 6 more unique teams in other states to test max 7 cap (total 9 unique teams)
        for ($i = 1; $i <= 6; $i++) {
            $t = $this->makeTeam($host, "Extra Team {$i}", 'Pune', 'Maharashtra');
            $this->makeOpenMatch($host, $t, [
                'match_date' => '2027-01-1' . $i,
                'target_district' => 'Pune',
                'target_state' => 'Maharashtra',
            ]);
        }

        $component = Livewire::actingAs($viewer)->test(HomeLiveScores::class);
        $carousel = $component->viewData('openMatchCarousel');

        $this->assertCount(7, $carousel);
        $this->assertSame(7, $carousel->pluck('challenger_team_id')->unique()->count());

        // Location priority: New Delhi (same city) -> Dwarka (same state) -> Mumbai (fallback)
        $this->assertSame($nearest->id, $carousel[0]->id);
        $this->assertSame($stateMatch->id, $carousel[1]->id);
        $this->assertSame($fallbackMatch->id, $carousel[2]->id);

        // Later match for Multi Match XI must not appear
        $component->assertSee('Nearest Ground')->assertDontSee('Later Ground');

        Carbon::setTestNow();
    }
}
