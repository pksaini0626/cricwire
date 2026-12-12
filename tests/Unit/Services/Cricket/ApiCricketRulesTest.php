<?php

namespace Tests\Unit\Services\Cricket;

use App\Services\Cricket\ApiCricketService;
use App\Services\Cricket\MatchStateNormalizer;
use Tests\TestCase;

class ApiCricketRulesTest extends TestCase
{
    public function test_overs_to_balls_and_balls_to_overs_normalize_19_point_6(): void
    {
        $this->assertSame(120, MatchStateNormalizer::oversToBalls('19.6'));
        $this->assertSame('20', MatchStateNormalizer::ballsToOvers(120));
        $this->assertSame('19.5', MatchStateNormalizer::ballsToOvers(119));
        $this->assertSame('0', MatchStateNormalizer::ballsToOvers(0));

        $formatted = MatchStateNormalizer::formatScoreWithOvers('215/4 (19.6)', []);
        $this->assertSame('215/4 (20)', $formatted);
    }

    public function test_sa_vs_ban_cancelled_no_result_and_projected_score_hidden(): void
    {
        $raw = [
            'event_key' => '1001',
            'league_name' => 'SA vs BAN',
            'league_key' => '10',
            'league_round' => '3rd T20I',
            'event_type' => 'T20I',
            'event_home_team' => 'South Africa',
            'event_away_team' => 'Bangladesh',
            'event_home_final_result' => '215/4 (19.6)',
            'event_away_final_result' => '',
            'event_status' => 'No Result',
            'event_status_info' => 'Match Cancelled due to rain',
            'event_live' => '1', // Must NOT override terminal!
        ];

        $this->assertSame('Finished', MatchStateNormalizer::classifyApiCricketStatus($raw));

        $service = new ApiCricketService();
        $normalized = $service->normalizeEvent($raw, 'light');

        $this->assertSame('Finished', $normalized['match_status']);
        $this->assertFalse($normalized['is_live']);
        $this->assertSame('3rd T20I', $normalized['match_desc']);
        $this->assertSame('Match Cancelled due to rain', $normalized['result']);

        // Projected score must be null when finished
        $projected = MatchStateNormalizer::computeProjectedScore(215, '19.6', 'T20', false, true);
        $this->assertNull($projected);

        // When live 1st innings at 19.6 (20 overs complete), projected is also null (innings complete)
        $projectedComplete = MatchStateNormalizer::computeProjectedScore(215, '19.6', 'T20', false, false);
        $this->assertNull($projectedComplete);

        // When live 1st innings at 10.0 overs with 107 runs, CRR = 10.70
        $projectedLive = MatchStateNormalizer::computeProjectedScore(107, '10.0', 'T20', false, false);
        $this->assertNotNull($projectedLive);
        $this->assertSame('10.70', $projectedLive['crr']);
    }

    public function test_partnership_and_last_wicket_when_wickets_gt_zero_and_fow_empty(): void
    {
        $match = [
            'current_runs' => 215,
            'current_overs' => '19.6',
        ];
        $scorecardData = [
            'innings' => [
                [
                    'runs' => 215,
                    'overs' => '19.6',
                    'wickets' => 4,
                    'fall_of_wickets' => [],
                    'batting' => [
                        ['name' => 'De Kock', 'runs' => 20, 'balls' => 15, 'dismissal' => 'c Litton b Taskin'],
                        ['name' => 'Brevis', 'runs' => 66, 'balls' => 42, 'dismissal' => 'not out'],
                        ['name' => 'Ferreira', 'runs' => 100, 'balls' => 50, 'dismissal' => 'not out'],
                    ],
                ],
            ],
        ];
        $liveBatters = [
            ['name' => 'Brevis', 'runs' => 66, 'balls' => 42],
            ['name' => 'Ferreira', 'runs' => 100, 'balls' => 50],
        ];

        $stats = MatchStateNormalizer::computeKeyStats($match, $scorecardData, $liveBatters, '', null);
        $this->assertSame('166 (92)', $stats['partnership']);
        $this->assertNotSame('No wicket fallen yet', $stats['last_wicket']);
        $this->assertStringContainsString('De Kock', $stats['last_wicket']);
    }

    public function test_test_stumps_stays_live_and_combined_score(): void
    {
        $raw = [
            'event_key' => '2002',
            'league_name' => 'Test Series',
            'league_key' => '20',
            'league_round' => '1st Test',
            'event_type' => 'Test',
            'event_home_team' => 'Australia',
            'event_away_team' => 'India',
            'event_home_final_result' => '251 & 307/7d',
            'event_away_final_result' => '224 & 319',
            'event_status' => 'Stumps',
            'event_status_info' => 'Day 4: India trail by 15 runs',
            'event_live' => '0',
        ];

        $status = MatchStateNormalizer::classifyApiCricketStatus($raw);
        $this->assertSame('Live-Stumps', $status);
        $this->assertTrue(MatchStateNormalizer::isLiveStatus($status));

        $service = new ApiCricketService();
        $normalized = $service->normalizeEvent($raw, 'light');
        $this->assertSame(['251', '307/7d'], $normalized['score_a_innings']);
        $this->assertSame(['224', '319'], $normalized['score_b_innings']);
    }
}
