<?php

namespace App\Services;

use App\Models\LocalBall;
use App\Models\LocalMatch;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;

class LocalTournamentStatsService
{
    public const COUNTED_STATUSES = [
        LocalMatch::STATUS_LIVE,
        LocalMatch::STATUS_INNINGS_BREAK,
        LocalMatch::STATUS_INTERRUPTED,
        LocalMatch::STATUS_PENDING_CONFIRMATION,
        LocalMatch::STATUS_DISPUTED,
        LocalMatch::STATUS_COMPLETED,
    ];

    public const LIVE_STATUSES = [
        LocalMatch::STATUS_LIVE,
        LocalMatch::STATUS_INNINGS_BREAK,
    ];

    public const BOWLER_WICKET_TYPES = ['bowled', 'caught', 'lbw', 'stumped', 'hit wicket'];

    public const MVP_RULES = [
        'run' => 1,
        'four_bonus' => 1,
        'six_bonus' => 2,
        'fifty_bonus' => 10,
        'hundred_bonus' => 20,
        'duck' => -5,
        'wicket' => 20,
        'three_wicket_bonus' => 10,
        'five_wicket_bonus' => 20,
        'catch' => 8,
        'stumping' => 12,
        'run_out' => 8,
        'man_of_the_match' => 15,
    ];

    public function forTournament(LocalTournament $tournament): array
    {
        $cacheKey = "local_tournament:{$tournament->id}:leaderboard";
        try {
            $cached = \Illuminate\Support\Facades\Cache::store('redis')->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Fall through to DB calculation if Redis is unavailable.
        }

        $result = $this->computeForTournament($tournament);

        try {
            \Illuminate\Support\Facades\Cache::store('redis')->put($cacheKey, $result, 60);
        } catch (\Throwable $e) {
            // Best-effort cache write.
        }

        return $result;
    }

    private function computeForTournament(LocalTournament $tournament): array
    {
        $matches = LocalMatch::query()
            ->where('tournament_id', $tournament->id)
            ->whereIn('status', self::COUNTED_STATUSES)
            ->get(['id', 'status', 'man_of_match_member_id']);

        $matchIds = $matches->pluck('id')->all();
        $hasLive = $matches->whereIn('status', self::LIVE_STATUSES)->isNotEmpty();

        $balls = empty($matchIds)
            ? collect()
            : LocalBall::query()
                ->whereIn('local_match_id', $matchIds)
                ->orderBy('id')
                ->get([
                    'id', 'local_match_id', 'innings_id',
                    'striker_member_id', 'non_striker_member_id', 'bowler_member_id',
                    'dismissed_member_id', 'fielder_member_id',
                    'runs', 'extras', 'extra_type', 'is_wicket', 'wicket_type',
                ]);

        if ($balls->isEmpty()) {
            return [
                'has_balls' => false,
                'has_live' => $hasLive,
                'fielding_captured' => false,
                'mom_captured' => false,
                'batting' => [],
                'bowling' => [],
                'mvp' => [],
            ];
        }

        $momCounts = [];
        foreach ($matches as $match) {
            if ($match->man_of_match_member_id) {
                $momCounts[$match->man_of_match_member_id] = ($momCounts[$match->man_of_match_member_id] ?? 0) + 1;
            }
        }
        $momCaptured = ! empty($momCounts);
        $fieldingCaptured = $balls->contains(fn ($b) => $b->fielder_member_id && $b->is_wicket);

        $memberIds = [];
        foreach ($balls as $ball) {
            foreach (['striker_member_id', 'non_striker_member_id', 'bowler_member_id', 'dismissed_member_id', 'fielder_member_id'] as $col) {
                if ($ball->{$col}) {
                    $memberIds[$ball->{$col}] = true;
                }
            }
        }
        foreach (array_keys($momCounts) as $id) {
            $memberIds[$id] = true;
        }

        $members = LocalTeamMember::query()
            ->with(['team:id,name', 'user:id,name,captain_username,avatar'])
            ->whereIn('id', array_keys($memberIds))
            ->get()
            ->keyBy('id');

        $batting = [];
        $bowling = [];
        $fielding = [];
        $teamsByMember = [];
        $inningsBatters = [];
        $inningsBowlers = [];

        $ensureBatter = function (int $memberId, int $inningsId) use (&$batting, &$inningsBatters, &$teamsByMember, $members) {
            $key = $memberId . ':' . $inningsId;
            if (! isset($batting[$memberId])) {
                $batting[$memberId] = [
                    'innings' => 0, 'runs' => 0, 'balls' => 0, 'fours' => 0, 'sixes' => 0,
                    'outs' => 0, 'high' => 0, 'high_not_out' => false,
                    'fifties' => 0, 'hundreds' => 0, 'ducks' => 0,
                ];
            }
            if (! isset($inningsBatters[$key])) {
                $inningsBatters[$key] = ['member_id' => $memberId, 'runs' => 0, 'balls' => 0, 'fours' => 0, 'sixes' => 0, 'out' => false];
                $batting[$memberId]['innings']++;
                $this->trackTeam($teamsByMember, $memberId, $members);
            }
        };

        foreach ($balls as $ball) {
            $inningsId = (int) $ball->innings_id;
            $extra = $ball->extra_type;
            $runs = (int) $ball->runs;
            $extraRuns = (int) $ball->extras;

            if ($ball->striker_member_id) {
                $ensureBatter((int) $ball->striker_member_id, $inningsId);
            }
            if ($ball->non_striker_member_id) {
                $ensureBatter((int) $ball->non_striker_member_id, $inningsId);
            }

            if ($ball->striker_member_id) {
                $key = $ball->striker_member_id . ':' . $inningsId;
                if ($extra !== 'wide') {
                    $inningsBatters[$key]['balls']++;
                }
                if ($extra === null || $extra === 'noball') {
                    $inningsBatters[$key]['runs'] += $runs;
                    if ($runs === 4) {
                        $inningsBatters[$key]['fours']++;
                    } elseif ($runs === 6) {
                        $inningsBatters[$key]['sixes']++;
                    }
                }
            }

            if ($ball->bowler_member_id) {
                $bowlerId = (int) $ball->bowler_member_id;
                if (! isset($bowling[$bowlerId])) {
                    $bowling[$bowlerId] = [
                        'innings' => 0, 'legal_balls' => 0, 'runs' => 0, 'wickets' => 0,
                        'best_w' => 0, 'best_r' => 0, 'three_plus' => 0, 'five_plus' => 0,
                    ];
                    $this->trackTeam($teamsByMember, $bowlerId, $members);
                }
                $bKey = $bowlerId . ':' . $inningsId;
                if (! isset($inningsBowlers[$bKey])) {
                    $inningsBowlers[$bKey] = ['member_id' => $bowlerId, 'legal_balls' => 0, 'runs' => 0, 'wickets' => 0];
                    $bowling[$bowlerId]['innings']++;
                }
                if (! in_array($extra, ['wide', 'noball'], true)) {
                    $inningsBowlers[$bKey]['legal_balls']++;
                }
                $conceded = in_array($extra, ['bye', 'legbye'], true) ? 0 : ($runs + $extraRuns);
                $inningsBowlers[$bKey]['runs'] += $conceded;
            }

            if ($ball->is_wicket) {
                $wType = strtolower((string) $ball->wicket_type);
                $dismissedId = $ball->dismissed_member_id ? (int) $ball->dismissed_member_id : null;

                if ($dismissedId) {
                    $dKey = $dismissedId . ':' . $inningsId;
                    $isRetiredHurt = str_contains($wType, 'retired') && str_contains($wType, 'hurt');
                    if (isset($inningsBatters[$dKey]) && ! $isRetiredHurt) {
                        $inningsBatters[$dKey]['out'] = true;
                    }
                }

                if ($ball->bowler_member_id && in_array($wType, self::BOWLER_WICKET_TYPES, true)) {
                    $bKey = $ball->bowler_member_id . ':' . $inningsId;
                    if (isset($inningsBowlers[$bKey])) {
                        $inningsBowlers[$bKey]['wickets']++;
                    }
                }

                if ($ball->fielder_member_id && in_array($wType, ['caught', 'stumped', 'run out'], true)) {
                    $fielderId = (int) $ball->fielder_member_id;
                    if (! isset($fielding[$fielderId])) {
                        $fielding[$fielderId] = ['catches' => 0, 'stumpings' => 0, 'run_outs' => 0, 'points' => 0];
                        $this->trackTeam($teamsByMember, $fielderId, $members);
                    }
                    if ($wType === 'caught') {
                        $fielding[$fielderId]['catches']++;
                        $fielding[$fielderId]['points'] += self::MVP_RULES['catch'];
                    } elseif ($wType === 'stumped') {
                        $fielding[$fielderId]['stumpings']++;
                        $fielding[$fielderId]['points'] += self::MVP_RULES['stumping'];
                    } else {
                        $fielding[$fielderId]['run_outs']++;
                        $fielding[$fielderId]['points'] += self::MVP_RULES['run_out'];
                    }
                }
            }
        }

        foreach ($inningsBatters as $inn) {
            $id = $inn['member_id'];
            $b = &$batting[$id];
            $b['runs'] += $inn['runs'];
            $b['balls'] += $inn['balls'];
            $b['fours'] += $inn['fours'];
            $b['sixes'] += $inn['sixes'];
            if ($inn['out']) {
                $b['outs']++;
            }
            if ($inn['runs'] > $b['high']) {
                $b['high'] = $inn['runs'];
                $b['high_not_out'] = ! $inn['out'];
            } elseif ($inn['runs'] === $b['high'] && ! $inn['out']) {
                $b['high_not_out'] = true;
            }
            if ($inn['runs'] >= 100) {
                $b['hundreds']++;
            } elseif ($inn['runs'] >= 50) {
                $b['fifties']++;
            }
            if ($inn['out'] && $inn['runs'] === 0) {
                $b['ducks']++;
            }
            unset($b);
        }

        foreach ($inningsBowlers as $inn) {
            $id = $inn['member_id'];
            $b = &$bowling[$id];
            $b['legal_balls'] += $inn['legal_balls'];
            $b['runs'] += $inn['runs'];
            $b['wickets'] += $inn['wickets'];
            if ($inn['legal_balls'] > 0) {
                if ($inn['wickets'] > $b['best_w'] || ($inn['wickets'] === $b['best_w'] && $inn['runs'] < $b['best_r'])) {
                    $b['best_w'] = $inn['wickets'];
                    $b['best_r'] = $inn['runs'];
                }
                if ($inn['wickets'] >= 5) {
                    $b['five_plus']++;
                } elseif ($inn['wickets'] >= 3) {
                    $b['three_plus']++;
                }
            }
            unset($b);
        }

        $battingRows = [];
        foreach ($batting as $id => $b) {
            if ($b['innings'] === 0) {
                continue;
            }
            $average = $b['outs'] > 0 ? round($b['runs'] / $b['outs'], 2) : null;
            $sr = $b['balls'] > 0 ? round($b['runs'] / $b['balls'] * 100, 2) : null;
            $battingRows[$id] = [
                'member_id' => $id,
                'innings' => $b['innings'],
                'runs' => $b['runs'],
                'balls' => $b['balls'],
                'high' => $b['high'] . ($b['high_not_out'] ? '*' : ''),
                'average' => $average !== null ? number_format($average, 2) : '—',
                'sr' => $sr !== null ? number_format($sr, 2) : '—',
                'fours' => $b['fours'],
                'sixes' => $b['sixes'],
                'fifties' => $b['fifties'],
                'hundreds' => $b['hundreds'],
                '_avg' => $average ?? -1,
                '_sr' => $sr ?? 0,
            ];
        }
        usort($battingRows, fn ($a, $b) => [$b['runs'], $b['_sr'], $b['_avg']] <=> [$a['runs'], $a['_sr'], $a['_avg']]);

        $bowlingRows = [];
        foreach ($bowling as $id => $b) {
            if ($b['innings'] === 0) {
                continue;
            }
            $overs = intdiv($b['legal_balls'], 6) . '.' . ($b['legal_balls'] % 6);
            $economy = $b['legal_balls'] > 0 ? round($b['runs'] / ($b['legal_balls'] / 6), 2) : null;
            $average = $b['wickets'] > 0 ? round($b['runs'] / $b['wickets'], 2) : null;
            $strikeRate = $b['wickets'] > 0 ? round($b['legal_balls'] / $b['wickets'], 2) : null;
            $bowlingRows[$id] = [
                'member_id' => $id,
                'innings' => $b['innings'],
                'overs' => $overs,
                'wickets' => $b['wickets'],
                'best' => $b['best_w'] . '/' . $b['best_r'],
                'average' => $average !== null ? number_format($average, 2) : '—',
                'economy' => $economy !== null ? number_format($economy, 2) : '—',
                'strike_rate' => $strikeRate !== null ? number_format($strikeRate, 2) : '—',
                '_eco' => $economy ?? PHP_INT_MAX,
                '_avg' => $average ?? PHP_INT_MAX,
            ];
        }
        usort($bowlingRows, fn ($a, $b) => [$b['wickets'], $a['_eco'], $a['_avg']] <=> [$a['wickets'], $b['_eco'], $b['_avg']]);

        $mvpIds = array_unique(array_merge(
            array_keys($batting),
            array_keys($bowling),
            $fieldingCaptured ? array_keys($fielding) : [],
            $momCaptured ? array_keys($momCounts) : []
        ));

        $mvpRows = [];
        foreach ($mvpIds as $id) {
            $b = $batting[$id] ?? null;
            $bo = $bowling[$id] ?? null;
            $f = $fielding[$id] ?? null;
            $mom = $momCounts[$id] ?? 0;

            $battingPts = 0;
            if ($b && $b['innings'] > 0) {
                $battingPts = $b['runs']
                    + $b['fours'] * self::MVP_RULES['four_bonus']
                    + $b['sixes'] * self::MVP_RULES['six_bonus']
                    + $b['fifties'] * self::MVP_RULES['fifty_bonus']
                    + $b['hundreds'] * self::MVP_RULES['hundred_bonus']
                    + $b['ducks'] * self::MVP_RULES['duck'];
            }
            $bowlingPts = 0;
            if ($bo && $bo['innings'] > 0) {
                $bowlingPts = $bo['wickets'] * self::MVP_RULES['wicket']
                    + $bo['three_plus'] * self::MVP_RULES['three_wicket_bonus']
                    + $bo['five_plus'] * self::MVP_RULES['five_wicket_bonus'];
            }
            $fieldingPts = $fieldingCaptured ? (int) ($f['points'] ?? 0) : 0;
            $momPts = $momCaptured ? $mom * self::MVP_RULES['man_of_the_match'] : 0;

            $mvpRows[$id] = [
                'member_id' => $id,
                'batting_points' => $battingPts,
                'bowling_points' => $bowlingPts,
                'fielding_points' => $fieldingPts,
                'mom_points' => $momPts,
                'total' => $battingPts + $bowlingPts + $fieldingPts + $momPts,
                'runs' => $b['runs'] ?? 0,
                'wickets' => $bo['wickets'] ?? 0,
                'innings' => $b['innings'] ?? 0,
                'bowling_innings' => $bo['innings'] ?? 0,
            ];
        }
        usort($mvpRows, fn ($a, $b) => [$b['total'], $b['wickets'], $b['runs']] <=> [$a['total'], $a['wickets'], $a['runs']]);

        return [
            'has_balls' => true,
            'has_live' => $hasLive,
            'fielding_captured' => $fieldingCaptured,
            'mom_captured' => $momCaptured,
            'batting' => $this->decorate($battingRows, $members, $teamsByMember, 'batting', $fieldingCaptured, $momCaptured),
            'bowling' => $this->decorate($bowlingRows, $members, $teamsByMember, 'bowling', $fieldingCaptured, $momCaptured),
            'mvp' => $this->decorate($mvpRows, $members, $teamsByMember, 'mvp', $fieldingCaptured, $momCaptured),
        ];
    }

    private function trackTeam(array &$teamsByMember, int $memberId, $members): void
    {
        $name = $members->get($memberId)?->team?->name;
        if ($name) {
            $teamsByMember[$memberId][$name] = true;
        }
    }

    private function decorate(array $rows, $members, array $teamsByMember, string $tab, bool $fieldingCaptured, bool $momCaptured): array
    {
        $out = [];
        foreach ($rows as $index => $row) {
            $member = $members->get($row['member_id']);
            $user = $member?->user;
            $name = trim((string) ($member?->player_name ?: $member?->user?->name ?: 'Player'));
            $hasPhoto = $user && ProfileCompletionService::hasUploadedPhoto($user);
            $profileUrl = $user
                ? route('local-cricket.players.show', ['identifier' => $user->captain_username ?: $user->id])
                : null;

            $detail = match ($tab) {
                'batting' => [
                    'Innings' => (string) $row['innings'],
                    'Highest Score' => (string) $row['high'],
                    'Average' => $row['average'],
                    'Strike Rate' => $row['sr'],
                    'Fours' => (string) $row['fours'],
                    'Sixes' => (string) $row['sixes'],
                    'Fifties' => (string) $row['fifties'],
                    'Hundreds' => (string) $row['hundreds'],
                ],
                'bowling' => [
                    'Innings' => (string) $row['innings'],
                    'Overs' => (string) $row['overs'],
                    'Best Bowling' => (string) $row['best'],
                    'Average' => $row['average'],
                    'Economy' => $row['economy'],
                    'Strike Rate' => $row['strike_rate'],
                ],
                default => array_filter([
                    'Batting Points' => (string) $row['batting_points'],
                    'Bowling Points' => (string) $row['bowling_points'],
                    'Fielding Points' => $fieldingCaptured ? (string) $row['fielding_points'] : null,
                    'Man of the Match Points' => $momCaptured ? (string) $row['mom_points'] : null,
                    'Runs' => (string) $row['runs'],
                    'Wickets' => (string) $row['wickets'],
                    'Innings' => (string) max($row['innings'], $row['bowling_innings']),
                ], fn ($v) => $v !== null),
            };

            $totalInnings = $tab === 'mvp' ? max($row['innings'], $row['bowling_innings']) : $row['innings'];

            $out[] = [
                'rank' => $index + 1,
                'member_id' => $row['member_id'],
                'name' => $name,
                'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
                'team' => implode(' · ', array_keys($teamsByMember[$row['member_id']] ?? [])),
                'photo_url' => $hasPhoto ? ProfileCompletionService::avatarUrl($user) : null,
                'profile_url' => $profileUrl,
                'main' => match ($tab) {
                    'batting' => (string) $row['runs'],
                    'bowling' => (string) $row['wickets'],
                    default => (string) $row['total'],
                },
                'sub' => match ($tab) {
                    'batting' => 'SR ' . $row['sr'],
                    'bowling' => 'Econ ' . $row['economy'],
                    default => 'Innings ' . $totalInnings,
                },
                'detail' => $detail,
            ];
        }

        return $out;
    }
}
