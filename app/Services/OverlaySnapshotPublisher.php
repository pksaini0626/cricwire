<?php

namespace App\Services;

use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OverlaySnapshotPublisher
{
    public const CACHE_TTL_SECONDS = 3600;

    public static function cacheKey(int $matchId): string
    {
        return "overlay:match:{$matchId}";
    }

    public static function snapshotPath(int $matchId): string
    {
        return "overlays/match-{$matchId}.json";
    }

    public function ensureToken(LocalMatch $match): string
    {
        if (filled($match->overlay_token)) {
            return (string) $match->overlay_token;
        }

        return $this->rotateToken($match);
    }

    public function rotateToken(LocalMatch $match): string
    {
        $token = Str::random(40);

        $updates = ['overlay_token' => $token];
        if (Schema::hasColumn('local_matches', 'overlay_token_rotated_at')) {
            $updates['overlay_token_rotated_at'] = now();
        }

        $match->update($updates);
        $this->publish($match->fresh());

        return $token;
    }

    public function validateToken(LocalMatch $match, ?string $token): bool
    {
        if (!filled($token) || !filled($match->overlay_token)) {
            return false;
        }

        return hash_equals((string) $match->overlay_token, (string) $token);
    }

    /**
     * Build and publish a lightweight, versioned, strictly public JSON snapshot.
     * NEVER include user emails, phone numbers, join requests, or organizer/admin IDs.
     *
     * @return array<string, mixed>
     */
    public function publish(LocalMatch $match): array
    {
        if (Schema::hasColumn('local_matches', 'overlay_version')) {
            $newVersion = ((int) ($match->overlay_version ?? 0)) + 1;
            $match->timestamps = false;
            $match->forceFill(['overlay_version' => $newVersion])->save();
            $match->timestamps = true;
        } else {
            $newVersion = (int) now()->timestamp;
        }

        $snapshot = $this->buildPublicSnapshot($match, $newVersion);

        Cache::put(self::cacheKey((int) $match->id), $snapshot, self::CACHE_TTL_SECONDS);

        try {
            Storage::disk('public')->put(
                self::snapshotPath((int) $match->id),
                json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            );
        } catch (\Throwable $e) {
            // Best-effort static JSON write; cache remains authoritative.
        }

        return $snapshot;
    }

    /**
     * Read cached snapshot or rebuild on cache miss.
     *
     * @return array<string, mixed>
     */
    public function getSnapshot(LocalMatch $match): array
    {
        $cached = Cache::get(self::cacheKey((int) $match->id));
        if (is_array($cached) && isset($cached['version'])) {
            return $cached;
        }

        return $this->publish($match);
    }

    /**
     * Strictly allow-listed public scoreboard fields only.
     *
     * @return array<string, mixed>
     */
    public function buildPublicSnapshot(LocalMatch $match, int $version): array
    {
        $match->loadMissing(['teamA', 'teamB', 'tournament']);

        $innings = LocalInning::where('local_match_id', $match->id)
            ->orderByDesc('innings_number')
            ->get();

        $current = $innings->firstWhere('status', 'live') ?? $innings->first();
        $first = $innings->firstWhere('innings_number', 1);

        $teamAName = (string) ($match->teamA?->name ?? 'Team A');
        $teamBName = (string) ($match->teamB?->name ?? 'Team B');
        $teamAShort = filled($match->teamA?->short_name) ? strtoupper(substr((string) $match->teamA->short_name, 0, 4)) : null;
        $teamBShort = filled($match->teamB?->short_name) ? strtoupper(substr((string) $match->teamB->short_name, 0, 4)) : null;
        $maxOvers = (int) ($match->max_overs ?: $match->overs ?: 20);

        $battingTeam = $teamAName;
        $bowlingTeam = $teamBName;
        $battingTeamShort = $teamAShort;
        $bowlingTeamShort = $teamBShort;
        $score = 0;
        $wickets = 0;
        $legalBalls = 0;
        $overs = '0.0';
        $target = null;
        $crr = '0.00';
        $rrr = null;
        $striker = null;
        $nonStriker = null;
        $bowler = null;
        $lastSixBalls = [];
        $inningsNumber = 1;

        if ($current) {
            $inningsNumber = (int) $current->innings_number;
            $battingTeam = (int) $current->batting_team_id === (int) $match->team_a_id ? $teamAName : $teamBName;
            $bowlingTeam = (int) $current->bowling_team_id === (int) $match->team_a_id ? $teamAName : $teamBName;
            $battingTeamShort = (int) $current->batting_team_id === (int) $match->team_a_id ? $teamAShort : $teamBShort;
            $bowlingTeamShort = (int) $current->bowling_team_id === (int) $match->team_a_id ? $teamAShort : $teamBShort;
            $score = (int) $current->total_runs;
            $wickets = (int) $current->wickets;
            $legalBalls = (int) $current->legal_balls;
            $overs = intdiv($legalBalls, 6) . '.' . ($legalBalls % 6);
            $crr = $legalBalls > 0 ? number_format($score / ($legalBalls / 6), 2, '.', '') : '0.00';

            if ($inningsNumber === 2) {
                $target = $current->target_runs !== null
                    ? (int) $current->target_runs
                    : ($first ? ((int) $first->total_runs + 1) : null);

                if ($target !== null) {
                    $runsNeeded = max(0, $target - $score);
                    $ballsRemaining = max(0, ($maxOvers * 6) - $legalBalls);
                    $rrr = $ballsRemaining > 0
                        ? number_format($runsNeeded / ($ballsRemaining / 6), 2, '.', '')
                        : ($runsNeeded === 0 ? '0.00' : null);
                }
            }

            $recentBalls = LocalBall::where('local_match_id', $match->id)
                ->where('innings_id', $current->id)
                ->orderByDesc('ball_number')
                ->limit(6)
                ->get();

            $latestBall = $recentBalls->first();
            if ($latestBall) {
                $striker = str_replace(' (Unverified)', '', (string) ($latestBall->striker_name ?? ''));
                $nonStriker = str_replace(' (Unverified)', '', (string) ($latestBall->non_striker_name ?? ''));
                $bowler = str_replace(' (Unverified)', '', (string) ($latestBall->bowler_name ?? ''));
            }

            $lastSixBalls = $recentBalls->reverse()->values()->map(function (LocalBall $b): string {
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

        $statusText = match ((string) $match->status) {
            LocalMatch::STATUS_LIVE => 'LIVE',
            LocalMatch::STATUS_INNINGS_BREAK => 'INNINGS BREAK',
            LocalMatch::STATUS_PENDING_CONFIRMATION => 'RESULT PENDING',
            LocalMatch::STATUS_COMPLETED => 'COMPLETED',
            LocalMatch::STATUS_CANCELLED => 'CANCELLED',
            default => strtoupper(str_replace('_', ' ', (string) $match->status)),
        };

        return [
            'version' => $version,
            'match_id' => (int) $match->id,
            'status' => (string) $match->status,
            'status_text' => $statusText,
            'result_text' => $match->result_text ? (string) $match->result_text : null,
            'tournament_name' => $match->tournament?->name ? (string) $match->tournament->name : null,
            'team_a' => $teamAName,
            'team_b' => $teamBName,
            'team_a_short' => $teamAShort,
            'team_b_short' => $teamBShort,
            'innings_number' => $inningsNumber,
            'batting_team' => $battingTeam,
            'bowling_team' => $bowlingTeam,
            'batting_team_short' => $battingTeamShort,
            'bowling_team_short' => $bowlingTeamShort,
            'score' => $score,
            'wickets' => $wickets,
            'overs' => $overs,
            'max_overs' => $maxOvers,
            'target' => $target,
            'crr' => $crr,
            'rrr' => $rrr,
            'striker' => $striker ?: null,
            'non_striker' => $nonStriker ?: null,
            'bowler' => $bowler ?: null,
            'last_six_balls' => $lastSixBalls,
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
