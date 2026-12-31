<?php

namespace App\Services;

use App\Events\LocalMatchLiveUpdated;
use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LocalMatchLiveSnapshotService
{
    public const LIVE_TTL_SECONDS = 21600;       // 6 hours
    public const COMPLETED_TTL_SECONDS = 86400;  // 24 hours

    public function __construct(
        private readonly OverlaySnapshotPublisher $overlayPublisher,
    ) {}

    public static function snapshotKey(int $matchId): string
    {
        return "local_match:{$matchId}:live_snapshot";
    }

    public static function versionKey(int $matchId): string
    {
        return "local_match:{$matchId}:live_version";
    }

    /**
     * Dedicated Redis store so we do not alter the site-wide default cache store.
     */
    public function store(): Repository
    {
        if (config('cache.default') === 'redis') {
            return Cache::store('redis');
        }

        return Cache::store();
    }

    public function getCurrentVersion(int $matchId): int
    {
        try {
            return (int) $this->store()->get(self::versionKey($matchId), 0);
        } catch (\Throwable $e) {
            Log::warning('LocalMatchLiveSnapshotService: Redis version read failed', [
                'match_id' => $matchId,
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

    private function incrementVersion(int $matchId): int
    {
        try {
            $store = $this->store();
            $key = self::versionKey($matchId);
            if (! $store->has($key)) {
                $store->forever($key, 1);

                return 1;
            }

            return (int) $store->increment($key);
        } catch (\Throwable $e) {
            Log::warning('LocalMatchLiveSnapshotService: Redis version increment failed', [
                'match_id' => $matchId,
                'error' => $e->getMessage(),
            ]);

            return (int) now()->timestamp;
        }
    }

    /**
     * Central publish entry point: bump version, build lightweight snapshot,
     * persist in Redis, and broadcast immediately (never breaks scoring on failure).
     *
     * @return array<string, mixed>
     */
    public function publishLiveUpdate(LocalMatch $match, string $updateType = 'ball'): array
    {
        $matchId = (int) $match->id;
        $version = $this->incrementVersion($matchId);
        $snapshot = $this->buildSnapshot($match, $version, $updateType);

        $ttl = $match->status === LocalMatch::STATUS_COMPLETED
            ? self::COMPLETED_TTL_SECONDS
            : self::LIVE_TTL_SECONDS;

        try {
            $this->store()->put(self::snapshotKey($matchId), $snapshot, $ttl);
        } catch (\Throwable $e) {
            Log::warning('LocalMatchLiveSnapshotService: Redis snapshot write failed', [
                'match_id' => $matchId,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            broadcast(new LocalMatchLiveUpdated($matchId, $snapshot));
        } catch (\Throwable $e) {
            Log::warning('LocalMatchLiveSnapshotService: broadcast failed', [
                'match_id' => $matchId,
                'update_type' => $updateType,
                'error' => $e->getMessage(),
            ]);
        }

        return $snapshot;
    }

    /**
     * Read snapshot from Redis or build & store on cache miss.
     *
     * @return array<string, mixed>
     */
    public function getSnapshot(LocalMatch $match): array
    {
        $matchId = (int) $match->id;

        try {
            $cached = $this->store()->get(self::snapshotKey($matchId));
            if (is_array($cached) && isset($cached['version'])) {
                return $cached;
            }
        } catch (\Throwable $e) {
            Log::warning('LocalMatchLiveSnapshotService: Redis snapshot read failed', [
                'match_id' => $matchId,
                'error' => $e->getMessage(),
            ]);
        }

        $version = max(1, $this->getCurrentVersion($matchId));
        $snapshot = $this->buildSnapshot($match, $version, 'status');

        $ttl = $match->status === LocalMatch::STATUS_COMPLETED
            ? self::COMPLETED_TTL_SECONDS
            : self::LIVE_TTL_SECONDS;

        try {
            $this->store()->put(self::snapshotKey($matchId), $snapshot, $ttl);
        } catch (\Throwable $e) {
            // Best effort.
        }

        return $snapshot;
    }

    /**
     * Build a compact public live snapshot by reusing OverlaySnapshotPublisher.
     * NEVER includes private data (scorer PIN, phone numbers, emails).
     *
     * @return array<string, mixed>
     */
    public function buildSnapshot(LocalMatch $match, int $version, string $updateType = 'ball'): array
    {
        $base = $this->overlayPublisher->buildPublicSnapshot($match, $version);

        $match->loadMissing(['teamA', 'teamB']);

        $current = LocalInning::where('local_match_id', $match->id)
            ->orderByDesc('innings_number')
            ->first();

        $battingTeamLogo = null;
        if ($current) {
            $team = (int) $current->batting_team_id === (int) $match->team_a_id
                ? $match->teamA
                : $match->teamB;
            $battingTeamLogo = $team?->logo_url ?? $team?->logo ?? null;
        }

        $runsNeeded = null;
        $ballsRemaining = null;
        if ($base['target'] !== null && (int) $base['innings_number'] === 2 && $current) {
            $maxOvers = (int) $base['max_overs'];
            $runsNeeded = max(0, (int) $base['target'] - (int) $base['score']);
            $ballsRemaining = max(0, ($maxOvers * 6) - (int) $current->legal_balls);
        }

        $recentBalls = [];
        $lastCommentary = null;
        $strikerStats = null;
        $nonStrikerStats = null;
        $bowlerStats = null;

        if ($current) {
            // Only last 12 balls with LIMIT (no full scan)
            $ballsDesc = LocalBall::where('local_match_id', $match->id)
                ->where('innings_id', $current->id)
                ->orderByDesc('ball_number')
                ->limit(12)
                ->get([
                    'ball_number',
                    'over_number',
                    'ball_in_over',
                    'striker_member_id',
                    'non_striker_member_id',
                    'bowler_member_id',
                    'striker_name',
                    'non_striker_name',
                    'bowler_name',
                    'runs',
                    'extras',
                    'extra_type',
                    'is_wicket',
                    'commentary',
                ]);

            $latestBall = $ballsDesc->first();
            if ($latestBall) {
                $lastCommentary = $latestBall->commentary
                    ? LocalCricketNoteService::cleanDisplayText((string) $latestBall->commentary)
                    : null;

                $strikerName = $this->cleanName($latestBall->striker_name);
                $nonStrikerName = $this->cleanName($latestBall->non_striker_name);
                $bowlerName = $this->cleanName($latestBall->bowler_name);

                // Fetch active batters & bowler stats in compact aggregate queries
                $strikerId = $latestBall->striker_member_id;
                $nonStrikerId = $latestBall->non_striker_member_id;
                $bowlerId = $latestBall->bowler_member_id;

                $batterIds = array_values(array_filter([$strikerId, $nonStrikerId]));
                $batterAgg = ! empty($batterIds)
                    ? LocalBall::where('local_match_id', $match->id)
                        ->where('innings_id', $current->id)
                        ->whereIn('striker_member_id', $batterIds)
                        ->selectRaw('striker_member_id, SUM(runs) as total_runs, SUM(CASE WHEN extra_type IS NULL OR extra_type NOT IN ("wide") THEN 1 ELSE 0 END) as balls, SUM(CASE WHEN runs = 4 AND (extra_type IS NULL OR extra_type = "") THEN 1 ELSE 0 END) as fours, SUM(CASE WHEN runs = 6 AND (extra_type IS NULL OR extra_type = "") THEN 1 ELSE 0 END) as sixes')
                        ->groupBy('striker_member_id')
                        ->get()
                        ->keyBy('striker_member_id')
                    : collect();

                if ($strikerId && $strikerName !== '') {
                    $row = $batterAgg->get($strikerId);
                    $strikerStats = [
                        'name' => $strikerName,
                        'runs' => (int) ($row->total_runs ?? 0),
                        'balls' => (int) ($row->balls ?? 0),
                        'fours' => (int) ($row->fours ?? 0),
                        'sixes' => (int) ($row->sixes ?? 0),
                    ];
                }

                if ($nonStrikerId && $nonStrikerName !== '') {
                    $row = $batterAgg->get($nonStrikerId);
                    $nonStrikerStats = [
                        'name' => $nonStrikerName,
                        'runs' => (int) ($row->total_runs ?? 0),
                        'balls' => (int) ($row->balls ?? 0),
                    ];
                }

                if ($bowlerId && $bowlerName !== '') {
                    $bRow = LocalBall::where('local_match_id', $match->id)
                        ->where('innings_id', $current->id)
                        ->where('bowler_member_id', $bowlerId)
                        ->selectRaw('SUM(CASE WHEN extra_type IS NULL OR extra_type NOT IN ("bye", "legbye") THEN runs + extras ELSE 0 END) as runs_conceded, SUM(CASE WHEN extra_type IS NULL OR extra_type NOT IN ("wide", "noball") THEN 1 ELSE 0 END) as legal_balls, SUM(CASE WHEN is_wicket = 1 THEN 1 ELSE 0 END) as wickets')
                        ->first();
                    $bLegal = (int) ($bRow->legal_balls ?? 0);
                    $bowlerStats = [
                        'name' => $bowlerName,
                        'overs' => intdiv($bLegal, 6) . '.' . ($bLegal % 6),
                        'runs' => (int) ($bRow->runs_conceded ?? 0),
                        'wickets' => (int) ($bRow->wickets ?? 0),
                    ];
                }
            }

            // Oldest -> newest order for display
            $recentBalls = $ballsDesc->reverse()->values()->map(function (LocalBall $b): string {
                if ($b->is_wicket) {
                    return 'W';
                }
                if ($b->extra_type === 'wide') {
                    return ((int) $b->runs > 0 ? $b->runs : '') . 'Wd';
                }
                if ($b->extra_type === 'noball') {
                    return ((int) $b->runs > 0 ? $b->runs : '') . 'Nb';
                }
                if ($b->extra_type === 'bye') {
                    return ((int) $b->runs) . 'B';
                }
                if ($b->extra_type === 'legbye') {
                    return ((int) $b->runs) . 'Lb';
                }

                return (string) ((int) $b->runs);
            })->all();
        }

        return [
            'match_id' => $base['match_id'],
            'version' => $version,
            'update_type' => $updateType,
            'status' => $base['status'],
            'status_text' => $base['status_text'],
            'innings_number' => $base['innings_number'],
            'batting_team' => $base['batting_team'],
            'batting_team_logo' => $battingTeamLogo,
            'score' => $base['score'],
            'wickets' => $base['wickets'],
            'overs' => $base['overs'],
            'run_rate' => $base['crr'],
            'target' => $base['target'],
            'runs_needed' => $runsNeeded,
            'balls_remaining' => $ballsRemaining,
            'required_run_rate' => $base['rrr'],
            'striker' => $strikerStats,
            'non_striker' => $nonStrikerStats,
            'bowler' => $bowlerStats,
            'recent_balls' => $recentBalls,
            'last_commentary' => $lastCommentary,
            'result_text' => $base['result_text'],
            'updated_at' => $base['updated_at'],
        ];
    }

    private function cleanName(?string $name): string
    {
        return trim(str_replace(' (Unverified)', '', (string) ($name ?? '')));
    }
}
