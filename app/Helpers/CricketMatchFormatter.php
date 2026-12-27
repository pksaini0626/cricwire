<?php

namespace App\Helpers;

use App\Services\Cricket\CricketLiveApiService;
use App\Services\Cricket\MatchStateNormalizer;

class CricketMatchFormatter
{
    /**
     * Normalize over strings, strictly rolling over ball .6 to the completed whole over.
     * e.g., 19.6 -> 20, 12.6 -> 13, 0.6 -> 1, 49.6 -> 50.
     */
    public static function normalizeOvers(string|float|int|null $overs): string
    {
        if ($overs === null || $overs === '') {
            return '';
        }
        $str = trim((string) $overs);
        $clean = trim(preg_replace('/\s*ov(?:ers)?\b/i', '', $str));
        if (preg_match('/^(\d+)\.(\d+)$/', $clean, $matches)) {
            $overInt = (int) $matches[1];
            $balls = (int) $matches[2];
            if ($balls >= 6) {
                $overInt += intdiv($balls, 6);
                $rem = $balls % 6;
                return $rem === 0 ? (string) $overInt : "{$overInt}.{$rem}";
            }
        }
        return $clean;
    }

    /**
     * Normalize score strings containing overs in parentheses or suffix, rolling over .6 balls.
     * e.g., "146/8 (19.6 ov)" -> "146/8 (20 ov)", "61/7 (12.6 ov)" -> "61/7 (13 ov)".
     */
    public static function normalizeScoreString(?string $score): string
    {
        if ($score === null || $score === '') {
            return '';
        }
        // Match (X.Y ov) or (X.Y)
        $normalized = preg_replace_callback('/\((\d+\.\d+)(\s*ov)?\)/i', function ($matches) {
            $norm = self::normalizeOvers($matches[1]);
            $suffix = !empty($matches[2]) ? $matches[2] : ' ov';
            return "({$norm}{$suffix})";
        }, $score);

        // Also replace bare X.Y ov outside parentheses if present
        $normalized = preg_replace_callback('/(?<=\s|^)(\d+\.\d+)\s*ov\b/i', function ($matches) {
            $norm = self::normalizeOvers($matches[1]);
            return "{$norm} ov";
        }, $normalized);

        return $normalized;
    }

    /**
     * Strip upstream API strings containing unreplaced template tokens like
     * "Match starts in {{MATCH_START_HOURS}} {{MATCH_START_MINS}}".
     */
    public static function sanitizeStatusText(?string $text): string
    {
        if ($text === null) {
            return '';
        }
        $trimmed = trim($text);
        if ($trimmed === '' || preg_match('/\{\{[^}]+\}\}/', $trimmed)) {
            return '';
        }
        return $trimmed;
    }

    /**
     * Normalize every match item so that ALL score, over, team, status, and date keys
     * are guaranteed to exist on every match array passed to views and components.
     */
    public static function formatMatchForCard(array $m): array
    {
        $id = $m['match_id'] ?? $m['id'] ?? $m['raw']['match_id'] ?? null;

        // Team names and shorts
        $teamA = $m['team_a'] ?? $m['team1'] ?? $m['raw']['first_team']['name'] ?? $m['raw']['first_team']['full_name'] ?? 'Team A';
        if (in_array(strtolower($teamA), ['team a', 'team-a', 'tma', ''], true) && !empty($m['raw']['first_team']['full_name'])) {
            $teamA = $m['raw']['first_team']['full_name'];
        }

        $teamB = $m['team_b'] ?? $m['team2'] ?? $m['raw']['second_team']['name'] ?? $m['raw']['second_team']['full_name'] ?? 'Team B';
        if (in_array(strtolower($teamB), ['team b', 'team-b', 'tmb', ''], true) && !empty($m['raw']['second_team']['full_name'])) {
            $teamB = $m['raw']['second_team']['full_name'];
        }

        $teamAShort = $m['team_a_short'] ?? $m['team1_short'] ?? $m['raw']['first_team']['short_name'] ?? $m['raw']['first_team']['name'] ?? CricketLiveApiService::generateTeamShort($teamA);
        $teamBShort = $m['team_b_short'] ?? $m['team2_short'] ?? $m['raw']['second_team']['short_name'] ?? $m['raw']['second_team']['name'] ?? CricketLiveApiService::generateTeamShort($teamB);

        // Team images
        $teamAImg = $m['team_a_img'] ?? $m['team_a_flag'] ?? $m['team1_flag'] ?? $m['raw']['first_team']['team_image_url'] ?? '';
        $teamBImg = $m['team_b_img'] ?? $m['team_b_flag'] ?? $m['team2_flag'] ?? $m['raw']['second_team']['team_image_url'] ?? '';

        // Normalized scores via single source of truth (MatchStateNormalizer)
        $bucket = MatchStateNormalizer::classify($m);
        $normalizedScores = MatchStateNormalizer::normalizeScores($m, [], $bucket);
        $overA = (string) ($m['team_a_over'] ?? $m['over_a'] ?? '');
        $overB = (string) ($m['team_b_over'] ?? $m['over_b'] ?? '');
        $cleanOverA = self::normalizeOvers(preg_replace('/\s*ov\b/i', '', $overA));
        $cleanOverB = self::normalizeOvers(preg_replace('/\s*ov\b/i', '', $overB));

        $scoreA = self::normalizeScoreString(MatchStateNormalizer::formatScoreWithOvers(
            $normalizedScores['score_a'],
            $m,
            'home',
            [],
            $cleanOverA !== '' ? $cleanOverA : null
        ));
        $scoreB = self::normalizeScoreString(MatchStateNormalizer::formatScoreWithOvers(
            $normalizedScores['score_b'],
            $m,
            'away',
            [],
            $cleanOverB !== '' ? $cleanOverB : null
        ));
        $rawScoreA = self::normalizeScoreString((string) ($m['team_a_scores'] ?? $m['score_a'] ?? $m['team_a_score'] ?? $m['score'] ?? $m['raw']['first_team']['score'] ?? ''));
        $rawScoreB = self::normalizeScoreString((string) ($m['team_b_scores'] ?? $m['score_b'] ?? $m['team_b_score'] ?? $m['raw']['second_team']['score'] ?? ''));

        // State / Status / Result
        $state = self::sanitizeStatusText((string) ($m['state'] ?? $m['raw']['state'] ?? ''));
        $statusNote = self::sanitizeStatusText((string) ($m['status_note'] ?? $m['raw']['status_detail'] ?? ''));
        $result = self::sanitizeStatusText((string) ($m['result'] ?? (str_contains(strtolower($statusNote), 'won') ? $statusNote : '')));
        $status = self::sanitizeStatusText((string) ($m['status'] ?? $m['raw']['status'] ?? $m['raw']['short_status'] ?? $m['match_status'] ?? $state));

        // Date and Time
        $startTime = (string) ($m['start_time'] ?? $m['match_date'] ?? $m['raw']['date'] ?? '');
        if ($startTime === '' && preg_match('/starts at\s+(.+)$/i', $statusNote, $startMatches)) {
            $startTime = trim($startMatches[1]);
        }
        $matchDate = (string) ($m['match_date'] ?? $m['date'] ?? $startTime);
        $matchTime = (string) ($m['match_time'] ?? $m['time'] ?? '');

        // Format and Match Desc
        $format = (string) ($m['format'] ?? $m['raw']['match_format'] ?? $m['raw']['format'] ?? $m['match_type'] ?? 'Match');
        $matchType = (string) ($m['match_type'] ?? $m['raw']['match_type'] ?? $format);
        $series = (string) ($m['series_name'] ?? $m['series'] ?? $m['raw']['series_name'] ?? 'Cricket Series');
        $matchDesc = (string) ($m['match_desc'] ?? $m['matchs'] ?? $m['raw']['match_desc'] ?? 'Match');
        $venue = (string) ($m['venue'] ?? $m['raw']['venue'] ?? '');

        return [
            'match_id' => $id,
            'id' => $id,
            'team_a' => $teamA,
            'team_b' => $teamB,
            'team_a_short' => $teamAShort,
            'team_b_short' => $teamBShort,
            'team_a_img' => $teamAImg,
            'team_b_img' => $teamBImg,
            'score' => $scoreA,
            'team_a_scores' => $scoreA,
            'team_b_scores' => $scoreB,
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'team_a_over' => $cleanOverA,
            'team_b_over' => $cleanOverB,
            'over_a' => $cleanOverA,
            'over_b' => $cleanOverB,
            'raw_score_a' => $rawScoreA,
            'raw_score_b' => $rawScoreB,
            'state' => $state,
            'status' => $status,
            'status_note' => $statusNote,
            'result' => $result,
            'need_run_ball' => (string) ($m['need_run_ball'] ?? ''),
            'start_time' => $startTime,
            'match_date' => $matchDate,
            'match_time' => $matchTime,
            'format' => $format,
            'match_type' => $matchType,
            'series' => $series,
            'series_name' => $series,
            'series_slug' => (string) ($m['series_slug'] ?? ''),
            'match_slug' => (string) ($m['match_slug'] ?? ''),
            'match_desc' => $matchDesc,
            'matchs' => $matchDesc,
            'venue' => $venue,
            'toss' => (string) ($m['toss'] ?? ''),
            'show_toss_banner' => (bool) ($m['show_toss_banner'] ?? false),
            'toss_status' => (string) ($m['toss_status'] ?? ''),
            'toss_text' => (string) ($m['toss_text'] ?? ''),
            'is_live' => $bucket === MatchStateNormalizer::BUCKET_LIVE,
            'is_completed' => $bucket === MatchStateNormalizer::BUCKET_FINISHED,
            'start_time_ist' => $m['start_time_ist'] ?? null,
            'timestamp' => $m['timestamp'] ?? $m['start_timestamp'] ?? null,
            'event_status_info' => $m['event_status_info'] ?? null,
            'target' => $m['target'] ?? $m['target_runs'] ?? null,
            'batters' => $m['batters'] ?? null,
            'bowlers' => $m['bowlers'] ?? null,
            'recent_balls' => $m['recent_balls'] ?? null,
            'live_inning' => $m['live_inning'] ?? null,
            'server_updated_at' => $m['server_updated_at'] ?? ($m['updated_at'] ?? null),
        ];
    }
}
