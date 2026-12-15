<?php

namespace Tests\Unit;

use App\Services\LocalCricketNrrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LocalCricketNrrServiceTest extends TestCase
{
    use RefreshDatabase;

    private LocalCricketNrrService $service;
    private int $tournamentId;
    private int $teamAId;
    private int $teamBId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new LocalCricketNrrService();

        $userId = DB::table('users')->insertGetId([
            'name' => 'Test Organiser',
            'email' => 'organiser@example.com',
            'password' => Hash::make('password'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->teamAId = DB::table('local_teams')->insertGetId([
            'created_by' => $userId,
            'created_by_user_id' => $userId,
            'name' => 'New Delhi',
            'slug' => 'new-delhi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->teamBId = DB::table('local_teams')->insertGetId([
            'created_by' => $userId,
            'created_by_user_id' => $userId,
            'name' => 'Old Delhi',
            'slug' => 'old-delhi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->tournamentId = DB::table('local_tournaments')->insertGetId([
            'organizer_id' => $userId,
            'name' => 'New Delhi vs Old Delhi Series',
            'slug' => 'new-delhi-vs-old-delhi-series',
            'category' => 'series',
            'ball_type' => 'tennis',
            'match_type' => 'limited_overs',
            'pitch_type' => 'turf',
            'max_overs' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('local_tournament_teams')->insert([
            [
                'local_tournament_id' => $this->tournamentId,
                'local_team_id' => $this->teamAId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'local_tournament_id' => $this->tournamentId,
                'local_team_id' => $this->teamBId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function test_normal_match_updates_points_and_nrr(): void
    {
        // 10-over match: Team A scores 100/4 in 10.0 overs (60 balls), Team B scores 85/7 in 10.0 overs (60 balls)
        $this->service->updateTeamNRR([
            'tournament_id' => $this->tournamentId,
            'status' => 'completed',
            'winner_team_id' => $this->teamAId,
            'max_overs' => 10,
            'team_a' => ['team_id' => $this->teamAId, 'runs' => 100, 'wickets' => 4, 'balls' => 60],
            'team_b' => ['team_id' => $this->teamBId, 'runs' => 85, 'wickets' => 7, 'balls' => 60],
        ]);

        $teamA = DB::table('local_tournament_teams')->where('local_team_id', $this->teamAId)->first();
        $teamB = DB::table('local_tournament_teams')->where('local_team_id', $this->teamBId)->first();

        $this->assertEquals(1, $teamA->matches_played);
        $this->assertEquals(1, $teamA->wins);
        $this->assertEquals(2, $teamA->points);
        $this->assertEquals(1.500, (float) $teamA->net_run_rate);

        $this->assertEquals(1, $teamB->matches_played);
        $this->assertEquals(1, $teamB->losses);
        $this->assertEquals(0, $teamB->points);
        $this->assertEquals(-1.500, (float) $teamB->net_run_rate);
    }

    public function test_all_out_innings_uses_full_allotted_balls(): void
    {
        // 20-over match: Team A is all out for 120 in 17.2 overs (104 balls) -> should count as 120 balls (20 overs)
        // Team B scores 121/3 in 15.0 overs (90 balls)
        $this->service->updateTeamNRR([
            'tournament_id' => $this->tournamentId,
            'status' => 'completed',
            'winner_team_id' => $this->teamBId,
            'max_overs' => 20,
            'max_wickets' => 10,
            'team_a' => [
                'team_id' => $this->teamAId,
                'runs' => 120,
                'wickets' => 10,
                'balls' => LocalCricketNrrService::oversToBalls('17.2'),
            ],
            'team_b' => [
                'team_id' => $this->teamBId,
                'runs' => 121,
                'wickets' => 3,
                'balls' => LocalCricketNrrService::oversToBalls('15.0'),
            ],
        ]);

        $teamA = DB::table('local_tournament_teams')->where('local_team_id', $this->teamAId)->first();
        $teamB = DB::table('local_tournament_teams')->where('local_team_id', $this->teamBId)->first();

        // Team A faced 120 balls (full 20 overs), conceded 121 in 90 balls (15 overs)
        // Team A NRR = (120 / 20) - (121 / 15) = 6.000 - 8.0667 = -2.067
        $this->assertEquals(120, $teamA->total_balls_faced);
        $this->assertEquals(90, $teamA->total_balls_bowled);
        $this->assertEquals(-2.067, (float) $teamA->net_run_rate);

        // Team B NRR = +2.067
        $this->assertEquals(90, $teamB->total_balls_faced);
        $this->assertEquals(120, $teamB->total_balls_bowled);
        $this->assertEquals(2.067, (float) $teamB->net_run_rate);
    }

    public function test_successful_chase_uses_actual_balls_faced(): void
    {
        // 20-over match: Team A scores 150/6 in 20 overs (120 balls)
        // Team B chases 151/4 in 16.3 overs (99 balls = 16.5 overs)
        $this->service->updateTeamNRR([
            'tournament_id' => $this->tournamentId,
            'status' => 'completed',
            'winner_team_id' => $this->teamBId,
            'max_overs' => 20,
            'team_a' => ['team_id' => $this->teamAId, 'runs' => 150, 'wickets' => 6, 'balls' => 120],
            'team_b' => [
                'team_id' => $this->teamBId,
                'runs' => 151,
                'wickets' => 4,
                'balls' => LocalCricketNrrService::oversToBalls('16.3'),
            ],
        ]);

        $teamB = DB::table('local_tournament_teams')->where('local_team_id', $this->teamBId)->first();

        $this->assertEquals(99, $teamB->total_balls_faced);
        // (151 / 16.5) - (150 / 20.0) = 9.1515 - 7.500 = +1.652
        $this->assertEquals(1.652, (float) $teamB->net_run_rate);
    }

    public function test_no_result_match_awards_one_point_and_excludes_nrr(): void
    {
        $this->service->updateTeamNRR([
            'tournament_id' => $this->tournamentId,
            'status' => 'no_result',
            'winner_team_id' => null,
            'max_overs' => 20,
            'team_a' => ['team_id' => $this->teamAId, 'runs' => 80, 'wickets' => 2, 'balls' => 60],
            'team_b' => ['team_id' => $this->teamBId, 'runs' => 0, 'wickets' => 0, 'balls' => 0],
        ]);

        $teamA = DB::table('local_tournament_teams')->where('local_team_id', $this->teamAId)->first();
        $teamB = DB::table('local_tournament_teams')->where('local_team_id', $this->teamBId)->first();

        $this->assertEquals(1, $teamA->matches_played);
        $this->assertEquals(1, $teamA->no_results);
        $this->assertEquals(1, $teamA->points);
        $this->assertEquals(0, $teamA->total_runs_scored);
        $this->assertEquals(0, $teamA->total_balls_faced);
        $this->assertEquals(0.000, (float) $teamA->net_run_rate);

        $this->assertEquals(1, $teamB->matches_played);
        $this->assertEquals(1, $teamB->no_results);
        $this->assertEquals(1, $teamB->points);
    }
}
