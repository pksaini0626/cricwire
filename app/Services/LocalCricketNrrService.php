<?php

namespace App\Services;

use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalTournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
     * Deterministically rebuild the entire Points Table and NRR for a tournament
     * from scratch inside a database transaction. Prevents double-counting and
     * handles ICC All-Out, Tie/Super Over, No Result/Abandoned/Cancelled, and Walkover.
     */
    public function recalculateTournamentStandings(LocalTournament $tournament): void
    {
        $defaultConfig = [
            'win' => 2,
            'tie' => 1,
            'nr' => 1,
            'loss' => 0,
        ];
        $config = array_merge($defaultConfig, is_array($tournament->points_config) ? $tournament->points_config : []);
        $ptsWin = (int) $config['win'];
        $ptsTie = (int) $config['tie'];
        $ptsNr = (int) $config['nr'];
        $ptsLoss = (int) $config['loss'];

        $hasStageType = Schema::hasColumn('local_matches', 'stage_type');
        $hasResultResolution = Schema::hasColumn('local_matches', 'result_resolution');

        DB::transaction(function () use ($tournament, $ptsWin, $ptsTie, $ptsNr, $ptsLoss, $hasStageType, $hasResultResolution) {
            DB::table('local_tournament_teams')
                ->where('local_tournament_id', $tournament->id)
                ->update([
                    'matches_played' => 0,
                    'wins' => 0,
                    'losses' => 0,
                    'ties' => 0,
                    'no_results' => 0,
                    'points' => 0,
                    'net_run_rate' => 0.000,
                    'total_runs_scored' => 0,
                    'total_balls_faced' => 0,
                    'total_runs_conceded' => 0,
                    'total_balls_bowled' => 0,
                    'updated_at' => now(),
                ]);

            $teamIds = DB::table('local_tournament_teams')
                ->where('local_tournament_id', $tournament->id)
                ->pluck('local_team_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($teamIds)) {
                return;
            }

            $stats = [];
            foreach ($teamIds as $tid) {
                $stats[$tid] = [
                    'matches_played' => 0,
                    'wins' => 0,
                    'losses' => 0,
                    'ties' => 0,
                    'no_results' => 0,
                    'points' => 0,
                    'total_runs_scored' => 0,
                    'total_balls_faced' => 0,
                    'total_runs_conceded' => 0,
                    'total_balls_bowled' => 0,
                ];
            }

            $matchesQuery = LocalMatch::query()
                ->with(['innings' => fn ($q) => $q->whereIn('innings_number', [1, 2])->orderBy('innings_number')])
                ->where('tournament_id', $tournament->id)
                ->whereIn('status', ['completed', 'finished', 'tie', 'tied', 'super_over', 'no_result', 'abandoned', 'cancelled', 'walkover']);

            if ($hasStageType) {
                $matchesQuery->where(function ($q) {
                    $q->whereNull('stage_type')
                        ->orWhereIn('stage_type', ['league', 'group']);
                });
            }

            $matches = $matchesQuery->get();

            foreach ($matches as $match) {
                $teamAId = (int) $match->team_a_id;
                $teamBId = (int) $match->team_b_id;
                if (!isset($stats[$teamAId]) || !isset($stats[$teamBId])) {
                    continue;
                }

                $status = strtolower((string) $match->status);
                $resolution = $hasResultResolution ? strtolower((string) ($match->result_resolution ?? 'normal')) : 'normal';
                $winnerId = $match->winner_team_id ? (int) $match->winner_team_id : null;

                // Cancelled -> no points for anyone, excluded from standings counts
                if ($status === 'cancelled' || $resolution === 'cancelled') {
                    continue;
                }

                // No Result / Abandoned -> shared NR points by default, 0 NRR impact;
                // tournament setting can turn sharing off (no points, match still counted)
                if (in_array($status, ['no_result', 'abandoned'], true) || in_array($resolution, ['no_result', 'abandoned'], true)) {
                    $sharePoints = $match->share_points_snapshot ?? ($tournament->share_abandoned_no_result_points ?? true);
                    $stats[$teamAId]['matches_played']++;
                    $stats[$teamAId]['no_results']++;
                    $stats[$teamBId]['matches_played']++;
                    $stats[$teamBId]['no_results']++;
                    if ($sharePoints) {
                        $stats[$teamAId]['points'] += $ptsNr;
                        $stats[$teamBId]['points'] += $ptsNr;
                    }
                    continue;
                }

                // Walkover / Forfeit -> Win/Loss points, 0 NRR impact
                if ($status === 'walkover' || in_array($resolution, ['walkover', 'forfeit'], true)) {
                    if ($winnerId === $teamAId || $winnerId === $teamBId) {
                        $loserId = $winnerId === $teamAId ? $teamBId : $teamAId;
                        $stats[$winnerId]['matches_played']++;
                        $stats[$winnerId]['wins']++;
                        $stats[$winnerId]['points'] += $ptsWin;
                        $stats[$loserId]['matches_played']++;
                        $stats[$loserId]['losses']++;
                        $stats[$loserId]['points'] += $ptsLoss;
                    }
                    continue;
                }

                // Completed / Finished / Tie / Super Over -> use ONLY main match innings (1 & 2)
                $innings = $match->innings;

                $first = $innings->firstWhere('innings_number', 1);
                $second = $innings->firstWhere('innings_number', 2);

                if (!$first || !$second) {
                    continue;
                }

                $firstTeamId = (int) $first->batting_team_id;
                $secondTeamId = (int) $second->batting_team_id;
                if (!isset($stats[$firstTeamId]) || !isset($stats[$secondTeamId])) {
                    continue;
                }

                $maxOvers = (float) ($match->max_overs ?: $match->overs ?: $tournament->max_overs ?: 20);
                $playersPerSide = max(2, (int) ($match->players_per_side ?: $tournament->players_per_side ?: 11));
                $allOutWickets = $playersPerSide - 1;

                $firstRuns = (int) $first->total_runs;
                $firstBalls = (int) $first->legal_balls;
                if ((int) $first->wickets >= $allOutWickets) {
                    $firstBalls = (int) round($maxOvers * 6);
                }

                $secondRuns = (int) $second->total_runs;
                $secondBalls = (int) $second->legal_balls;
                if ((int) $second->wickets >= $allOutWickets) {
                    $secondBalls = (int) round($maxOvers * 6);
                }

                $stats[$firstTeamId]['matches_played']++;
                $stats[$firstTeamId]['total_runs_scored'] += $firstRuns;
                $stats[$firstTeamId]['total_balls_faced'] += $firstBalls;
                $stats[$firstTeamId]['total_runs_conceded'] += $secondRuns;
                $stats[$firstTeamId]['total_balls_bowled'] += $secondBalls;

                $stats[$secondTeamId]['matches_played']++;
                $stats[$secondTeamId]['total_runs_scored'] += $secondRuns;
                $stats[$secondTeamId]['total_balls_faced'] += $secondBalls;
                $stats[$secondTeamId]['total_runs_conceded'] += $firstRuns;
                $stats[$secondTeamId]['total_balls_bowled'] += $firstBalls;

                $isTieNoWinner = ($match->margin_type === 'tie' || $resolution === 'tie') && $winnerId === null;
                if ($isTieNoWinner) {
                    $stats[$firstTeamId]['ties']++;
                    $stats[$firstTeamId]['points'] += $ptsTie;
                    $stats[$secondTeamId]['ties']++;
                    $stats[$secondTeamId]['points'] += $ptsTie;
                } elseif ($winnerId === $firstTeamId) {
                    $stats[$firstTeamId]['wins']++;
                    $stats[$firstTeamId]['points'] += $ptsWin;
                    $stats[$secondTeamId]['losses']++;
                    $stats[$secondTeamId]['points'] += $ptsLoss;
                } elseif ($winnerId === $secondTeamId) {
                    $stats[$secondTeamId]['wins']++;
                    $stats[$secondTeamId]['points'] += $ptsWin;
                    $stats[$firstTeamId]['losses']++;
                    $stats[$firstTeamId]['points'] += $ptsLoss;
                }
            }

            foreach ($stats as $tid => $row) {
                $nrr = self::calculateNrr(
                    $row['total_runs_scored'],
                    $row['total_balls_faced'],
                    $row['total_runs_conceded'],
                    $row['total_balls_bowled']
                );

                DB::table('local_tournament_teams')
                    ->where('local_tournament_id', $tournament->id)
                    ->where('local_team_id', $tid)
                    ->update([
                        'matches_played' => $row['matches_played'],
                        'wins' => $row['wins'],
                        'losses' => $row['losses'],
                        'ties' => $row['ties'],
                        'no_results' => $row['no_results'],
                        'points' => $row['points'],
                        'total_runs_scored' => $row['total_runs_scored'],
                        'total_balls_faced' => $row['total_balls_faced'],
                        'total_runs_conceded' => $row['total_runs_conceded'],
                        'total_balls_bowled' => $row['total_balls_bowled'],
                        'net_run_rate' => $nrr,
                        'updated_at' => now(),
                    ]);
            }
        });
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

    public const DEFAULT_TIEBREAKER_ORDER = ['points', 'nrr', 'wins', 'name'];

    public const TIEBREAKER_LABELS = [
        'points' => 'Points',
        'nrr' => 'Net Run Rate',
        'wins' => 'Wins',
        'losses' => 'Fewer Losses',
        'h2h' => 'Head-to-Head',
        'name' => 'Team Name',
    ];

    public function tiebreakerOrder(LocalTournament $tournament): array
    {
        $allowed = array_keys(self::TIEBREAKER_LABELS);
        $order = is_array($tournament->tiebreaker_order) ? $tournament->tiebreaker_order : [];
        $order = array_values(array_filter($order, fn ($k) => in_array($k, $allowed, true)));
        foreach (self::DEFAULT_TIEBREAKER_ORDER as $k) {
            if (! in_array($k, $order, true)) {
                $order[] = $k;
            }
        }

        return $order;
    }

    /**
     * @return \Illuminate\Support\Collection<int, \App\Models\LocalTeam>
     */
    public function sortedTeams(LocalTournament $tournament, $teams = null)
    {
        $teams = $teams ?? $tournament->teams;
        $order = $this->tiebreakerOrder($tournament);
        $h2h = in_array('h2h', $order, true) ? $this->headToHeadMap($tournament) : [];

        return $teams->sort(function ($a, $b) use ($order, $h2h) {
            foreach ($order as $key) {
                $cmp = match ($key) {
                    'points' => ((int) ($b->pivot->points ?? 0)) <=> ((int) ($a->pivot->points ?? 0)),
                    'wins' => ((int) ($b->pivot->wins ?? 0)) <=> ((int) ($a->pivot->wins ?? 0)),
                    'losses' => ((int) ($a->pivot->losses ?? 0)) <=> ((int) ($b->pivot->losses ?? 0)),
                    'nrr' => round((float) ($b->pivot->net_run_rate ?? 0), 3) <=> round((float) ($a->pivot->net_run_rate ?? 0), 3),
                    'h2h' => ((int) ($h2h[$a->id][$b->id] ?? 0)) <=> ((int) ($h2h[$b->id][$a->id] ?? 0)),
                    default => 0,
                };
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return strcasecmp((string) $a->name, (string) $b->name);
        })->values();
    }

    /**
     * Standings split into Overall + per-group tabs (group tabs only when groups exist).
     *
     * @return array<int, array{key: string, title: ?string, teams: \Illuminate\Support\Collection}>
     */
    public function standingsGroups(LocalTournament $tournament): array
    {
        $teams = $tournament->teams;
        $groups = $tournament->groups()->get();

        if ($groups->isEmpty()) {
            return [['key' => 'overall', 'title' => null, 'teams' => $this->sortedTeams($tournament, $teams)]];
        }

        $tabs = [['key' => 'overall', 'title' => 'Overall', 'teams' => $this->sortedTeams($tournament, $teams)]];
        foreach ($groups as $group) {
            $tabs[] = [
                'key' => 'group-'.$group->id,
                'title' => $group->name,
                'teams' => $this->sortedTeams(
                    $tournament,
                    $teams->filter(fn ($t) => (int) ($t->pivot->group_id ?? 0) === (int) $group->id)
                ),
            ];
        }

        return $tabs;
    }

    /**
     * Last N results per team, newest first: [teamId => ['W','L','NR','T',...]].
     */
    public function formMap(LocalTournament $tournament, int $limit = 5): array
    {
        $matches = $this->finishedLeagueMatches($tournament)
            ->sortBy(fn ($m) => sprintf(
                '%s-%010d',
                optional($m->last_status_updated_at ?? $m->updated_at)->format('YmdHis') ?? '00000000000000',
                $m->id
            ))
            ->values();

        $map = [];
        foreach ($matches as $match) {
            foreach ([(int) $match->team_a_id, (int) $match->team_b_id] as $tid) {
                $outcome = $this->outcomeForTeam($match, $tid, $tournament);
                if ($outcome !== null) {
                    $map[$tid][] = $outcome;
                }
            }
        }

        foreach ($map as $tid => $list) {
            $map[$tid] = array_slice(array_reverse($list), 0, $limit);
        }

        return $map;
    }

    /**
     * Human warnings about matches that are not reflected in the table.
     *
     * @return array<int, string>
     */
    public function standingsWarnings(LocalTournament $tournament): array
    {
        $warnings = [];
        $teamIds = $tournament->teams->pluck('id')->map(fn ($id) => (int) $id)->all();
        $missingScores = 0;
        $foreignTeams = 0;

        foreach ($this->finishedLeagueMatches($tournament) as $match) {
            $status = strtolower((string) $match->status);
            $resolution = strtolower((string) ($match->result_resolution ?? 'normal'));
            if ($status === 'cancelled' || $resolution === 'cancelled') {
                continue;
            }
            if (! in_array((int) $match->team_a_id, $teamIds, true) || ! in_array((int) $match->team_b_id, $teamIds, true)) {
                $foreignTeams++;
                continue;
            }
            if (in_array($status, ['no_result', 'abandoned', 'walkover'], true) || in_array($resolution, ['no_result', 'abandoned', 'walkover', 'forfeit'], true)) {
                continue;
            }
            $numbers = LocalInning::where('local_match_id', $match->id)->whereIn('innings_number', [1, 2])->pluck('innings_number')->unique();
            if ($numbers->count() < 2) {
                $missingScores++;
            }
        }

        if ($missingScores > 0) {
            $warnings[] = $missingScores.' completed match'.($missingScores === 1 ? '' : 'es').' has no full scorecard and is not counted in the table.';
        }
        if ($foreignTeams > 0) {
            $warnings[] = $foreignTeams.' result'.($foreignTeams === 1 ? '' : 's').' involve a team that is not part of this tournament and '.($foreignTeams === 1 ? 'was' : 'were').' ignored.';
        }

        return $warnings;
    }

    /**
     * @return array{teams: int, completed: int, total: int, remaining: int}
     */
    public function standingsSummary(LocalTournament $tournament): array
    {
        $matches = $this->finishedLeagueMatches($tournament);
        $completed = $matches->reject(fn ($m) => strtolower((string) $m->status) === 'cancelled' || strtolower((string) ($m->result_resolution ?? '')) === 'cancelled')->count();
        $total = $this->leagueMatchesQuery($tournament)->count();

        return [
            'teams' => $tournament->teams->count(),
            'completed' => $completed,
            'total' => $total,
            'remaining' => max(0, $total - $completed),
        ];
    }

    protected function finishedLeagueMatches(LocalTournament $tournament)
    {
        return $this->leagueMatchesQuery($tournament)
            ->whereIn('status', ['completed', 'finished', 'tie', 'tied', 'super_over', 'no_result', 'abandoned', 'cancelled', 'walkover'])
            ->orderBy('id')
            ->get();
    }

    protected function leagueMatchesQuery(LocalTournament $tournament)
    {
        $query = LocalMatch::query()->where('tournament_id', $tournament->id);

        if (Schema::hasColumn('local_matches', 'stage_type')) {
            $query->where(function ($q) {
                $q->whereNull('stage_type')->orWhereIn('stage_type', ['league', 'group']);
            });
        }

        return $query;
    }

    protected function outcomeForTeam(LocalMatch $match, int $teamId, LocalTournament $tournament): ?string
    {
        $status = strtolower((string) $match->status);
        $resolution = strtolower((string) ($match->result_resolution ?? 'normal'));
        $winnerId = $match->winner_team_id ? (int) $match->winner_team_id : null;

        if ($status === 'cancelled' || $resolution === 'cancelled') {
            return null;
        }
        if (in_array($status, ['no_result', 'abandoned'], true) || in_array($resolution, ['no_result', 'abandoned'], true)) {
            return 'NR';
        }
        if ($status === 'walkover' || in_array($resolution, ['walkover', 'forfeit'], true)) {
            return $winnerId === null ? 'NR' : ($winnerId === $teamId ? 'W' : 'L');
        }

        return $winnerId === null ? 'T' : ($winnerId === $teamId ? 'W' : 'L');
    }

    /**
     * @return array<int, array<int, int>> wins[a][b] = times a beat b
     */
    protected function headToHeadMap(LocalTournament $tournament): array
    {
        $map = [];
        foreach ($this->finishedLeagueMatches($tournament) as $match) {
            $winnerId = $match->winner_team_id ? (int) $match->winner_team_id : null;
            if ($winnerId === null) {
                continue;
            }
            $a = (int) $match->team_a_id;
            $b = (int) $match->team_b_id;
            $map[$winnerId][$winnerId === $a ? $b : $a] = ($map[$winnerId][$winnerId === $a ? $b : $a] ?? 0) + 1;
        }

        return $map;
    }
}
