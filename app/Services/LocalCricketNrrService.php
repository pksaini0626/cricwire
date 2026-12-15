<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class LocalCricketNrrService
{
    /**
     * Convert cricket overs notation (e.g. 18.4 or "18.4") into total legal balls.
     */
    public static function oversToBalls(int|float|string $overs): int
    {
        $parts = explode('.', (string) $overs);
        $completedOvers = (int) ($parts[0] ?? 0);
        $remainingBalls = isset($parts[1]) ? (int) substr($parts[1], 0, 1) : 0;

        return ($completedOvers * 6) + min(5, max(0, $remainingBalls));
    }

    /**
     * Format NRR to 3 decimal places with explicit + or - sign (e.g. +1.245, -0.412, +0.000).
     */
    public static function formatNrr(float $nrr): string
    {
        $rounded = round($nrr, 3);
        if ($rounded > 0) {
            return '+' . number_format($rounded, 3, '.', '');
        }
        if ($rounded < 0) {
            return number_format($rounded, 3, '.', '');
        }

        return '+0.000';
    }

    /**
     * Compute NRR from cumulative totals:
     * NRR = (Total Runs Scored / Total Overs Faced) - (Total Runs Conceded / Total Overs Bowled)
     */
    public static function calculateNrr(
        int $totalRunsScored,
        int $totalBallsFaced,
        int $totalRunsConceded,
        int $totalBallsBowled
    ): float {
        $forRate = $totalBallsFaced > 0 ? ($totalRunsScored / ($totalBallsFaced / 6.0)) : 0.0;
        $againstRate = $totalBallsBowled > 0 ? ($totalRunsConceded / ($totalBallsBowled / 6.0)) : 0.0;

        return round($forRate - $againstRate, 3);
    }

    /**
     * Update both teams' standings and cumulative NRR in `local_tournament_teams`
     * from a completed match scorecard.
     *
     * Expected $matchResult keys:
     * - tournament_id (int)
     * - status (string): 'completed', 'tie', 'super_over', 'no_result', 'abandoned', 'cancelled'
     * - winner_team_id (int|null)
     * - max_overs (int): allotted overs per side (e.g. 20 or 10)
     * - max_wickets (int, optional, default 10): wickets required for "All Out"
     * - is_dls (bool, optional, default false)
     * - dls_par_score (int|null, optional): par score for Team A when DLS is applied in 2nd innings
     * - dls_revised_overs (int|float|null, optional): revised overs quota for 2nd innings
     * - team_a: [
     *     'team_id' => int,
     *     'runs' => int,
     *     'wickets' => int,
     *     'balls' => int, // actual legal balls faced (main match only, exclude super over)
     *     'max_overs' => int|float|null, // optional per-innings override for rain-shortened 1st innings
     *   ]
     * - team_b: [
     *     'team_id' => int,
     *     'runs' => int,
     *     'wickets' => int,
     *     'balls' => int, // actual legal balls faced (main match only, exclude super over)
     *     'max_overs' => int|float|null, // optional per-innings override
     *   ]
     */
    public function updateTeamNRR(array $matchResult): void
    {
        $tournamentId = (int) $matchResult['tournament_id'];
        $status = strtolower((string) ($matchResult['status'] ?? 'completed'));
        $teamA = $matchResult['team_a'];
        $teamB = $matchResult['team_b'];
        $teamAId = (int) $teamA['team_id'];
        $teamBId = (int) $teamB['team_id'];
        $winnerTeamId = isset($matchResult['winner_team_id']) ? (int) $matchResult['winner_team_id'] : null;

        // Rule D: Abandoned / No Result / Cancelled matches are excluded from NRR totals,
        // but both teams still receive 1 point.
        if (in_array($status, ['no_result', 'abandoned', 'cancelled'], true)) {
            DB::transaction(function () use ($tournamentId, $teamAId, $teamBId) {
                $this->incrementStandingsOnly($tournamentId, $teamAId, 'no_result');
                $this->incrementStandingsOnly($tournamentId, $teamBId, 'no_result');
            });

            return;
        }

        $defaultMaxOvers = (float) ($matchResult['max_overs'] ?? 20);
        $maxWickets = (int) ($matchResult['max_wickets'] ?? 10);
        $isDls = (bool) ($matchResult['is_dls'] ?? false);

        // Determine runs and balls for Team A (1st innings) and Team B (2nd innings)
        $teamARuns = (int) $teamA['runs'];
        $teamABalls = (int) $teamA['balls'];
        $teamAMaxOvers = (float) ($teamA['max_overs'] ?? $defaultMaxOvers);

        $teamBRuns = (int) $teamB['runs'];
        $teamBBalls = (int) $teamB['balls'];
        $teamBMaxOvers = (float) ($teamB['max_overs'] ?? $defaultMaxOvers);

        // Rule A: Team Bowled Out (All Out) -> override actual balls faced with full quota of allotted balls
        if ((int) ($teamA['wickets'] ?? 0) >= $maxWickets) {
            $teamABalls = (int) round($teamAMaxOvers * 6);
        }

        // Rule B: Successful Chase -> keep actual balls faced; only override if Team B is All Out
        if ((int) ($teamB['wickets'] ?? 0) >= $maxWickets) {
            $teamBBalls = (int) round($teamBMaxOvers * 6);
        }

        // Rule C: DLS applied in 2nd innings -> adjust Team A's runs to DLS Par Score
        // and Team A's balls faced to the revised overs quota of the 2nd innings.
        if ($isDls && isset($matchResult['dls_par_score'])) {
            $teamARuns = (int) $matchResult['dls_par_score'];
            $revisedOvers = (float) ($matchResult['dls_revised_overs'] ?? $teamBMaxOvers);
            $teamABalls = (int) round($revisedOvers * 6);
        }

        // Rule E: Tied Matches & Super Overs -> main match runs & balls only (already passed in team_a/team_b)
        $isTie = in_array($status, ['tie', 'tied', 'super_over'], true) && $winnerTeamId === null;

        DB::transaction(function () use (
            $tournamentId,
            $teamAId,
            $teamBId,
            $teamARuns,
            $teamABalls,
            $teamBRuns,
            $teamBBalls,
            $winnerTeamId,
            $isTie
        ) {
            $teamAOutcome = $isTie ? 'tie' : ($winnerTeamId === $teamAId ? 'win' : 'loss');
            $teamBOutcome = $isTie ? 'tie' : ($winnerTeamId === $teamBId ? 'win' : 'loss');

            $this->applyTeamUpdate(
                $tournamentId,
                $teamAId,
                $teamAOutcome,
                runsScored: $teamARuns,
                ballsFaced: $teamABalls,
                runsConceded: $teamBRuns,
                ballsBowled: $teamBBalls
            );

            $this->applyTeamUpdate(
                $tournamentId,
                $teamBId,
                $teamBOutcome,
                runsScored: $teamBRuns,
                ballsFaced: $teamBBalls,
                runsConceded: $teamARuns,
                ballsBowled: $teamABalls
            );
        });
    }

    private function incrementStandingsOnly(int $tournamentId, int $teamId, string $outcome): void
    {
        $row = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournamentId)
            ->where('local_team_id', $teamId)
            ->lockForUpdate()
            ->first();

        if (!$row) {
            return;
        }

        DB::table('local_tournament_teams')
            ->where('id', $row->id)
            ->update([
                'matches_played' => $row->matches_played + 1,
                'no_results' => $row->no_results + 1,
                'points' => $row->points + 1,
                'updated_at' => now(),
            ]);
    }

    private function applyTeamUpdate(
        int $tournamentId,
        int $teamId,
        string $outcome,
        int $runsScored,
        int $ballsFaced,
        int $runsConceded,
        int $ballsBowled
    ): void {
        $row = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournamentId)
            ->where('local_team_id', $teamId)
            ->lockForUpdate()
            ->first();

        if (!$row) {
            return;
        }

        $newRunsScored = $row->total_runs_scored + $runsScored;
        $newBallsFaced = $row->total_balls_faced + $ballsFaced;
        $newRunsConceded = $row->total_runs_conceded + $runsConceded;
        $newBallsBowled = $row->total_balls_bowled + $ballsBowled;

        $nrr = self::calculateNrr($newRunsScored, $newBallsFaced, $newRunsConceded, $newBallsBowled);

        $wins = $row->wins + ($outcome === 'win' ? 1 : 0);
        $losses = $row->losses + ($outcome === 'loss' ? 1 : 0);
        $ties = $row->ties + ($outcome === 'tie' ? 1 : 0);
        $pointsAdd = match ($outcome) {
            'win' => 2,
            'tie' => 1,
            default => 0,
        };

        DB::table('local_tournament_teams')
            ->where('id', $row->id)
            ->update([
                'matches_played' => $row->matches_played + 1,
                'wins' => $wins,
                'losses' => $losses,
                'ties' => $ties,
                'points' => $row->points + $pointsAdd,
                'total_runs_scored' => $newRunsScored,
                'total_balls_faced' => $newBallsFaced,
                'total_runs_conceded' => $newRunsConceded,
                'total_balls_bowled' => $newBallsBowled,
                'net_run_rate' => $nrr,
                'updated_at' => now(),
            ]);
    }
}
