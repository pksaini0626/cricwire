<?php

namespace App\Services;

use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalTeamMember;
use App\Models\TeamChallengeSquad;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalMatchScorecardService
{
    /**
     * Calculate and persist the match result on LocalMatch in one place.
     */
    public function calculateAndStoreResult(LocalMatch $match, bool $pendingConfirmation = true): LocalMatch
    {
        $match->loadMissing(['teamA', 'teamB']);

        $innings = LocalInning::where('local_match_id', $match->id)
            ->orderBy('innings_number')
            ->get();

        $first = $innings->firstWhere('innings_number', 1);
        $second = $innings->firstWhere('innings_number', 2);

        $teamName = function (?int $teamId) use ($match): string {
            if ($teamId && (int) $teamId === (int) $match->team_a_id) {
                return $match->teamA?->name ?? 'Team A';
            }
            if ($teamId && (int) $teamId === (int) $match->team_b_id) {
                return $match->teamB?->name ?? 'Team B';
            }

            return 'Team';
        };

        $winnerTeamId = null;
        $marginType = null;
        $marginValue = null;
        $ballsRemaining = null;
        $resultText = 'Match ended without result';

        if ($first && $second) {
            $firstRuns = (int) $first->total_runs;
            $secondRuns = (int) $second->total_runs;

            if ($secondRuns > $firstRuns) {
                $winnerTeamId = (int) $second->batting_team_id;
                $maxWickets = max(1, ((int) ($match->players_per_side ?: 11)) - 1);
                $marginValue = max(0, $maxWickets - (int) $second->wickets);
                $maxBalls = ((int) ($match->max_overs ?: $match->overs ?: 20)) * 6;
                $ballsRemaining = max(0, $maxBalls - (int) $second->legal_balls);
                $marginType = 'wickets';

                $winnerName = $teamName($winnerTeamId);
                $wicketWord = $marginValue === 1 ? 'wicket' : 'wickets';
                $ballWord = $ballsRemaining === 1 ? 'ball' : 'balls';
                $resultText = "{$winnerName} won by {$marginValue} {$wicketWord}, {$ballsRemaining} {$ballWord} remaining";
            } elseif ($firstRuns > $secondRuns) {
                $winnerTeamId = (int) $first->batting_team_id;
                $marginValue = $firstRuns - $secondRuns;
                $marginType = 'runs';
                $ballsRemaining = null;

                $winnerName = $teamName($winnerTeamId);
                $runWord = $marginValue === 1 ? 'run' : 'runs';
                $resultText = "{$winnerName} won by {$marginValue} {$runWord}";
            } else {
                $winnerTeamId = null;
                $marginType = 'tie';
                $marginValue = null;
                $ballsRemaining = null;
                $resultText = 'Match tied';
            }
        }

        $match->update([
            'status' => $pendingConfirmation ? LocalMatch::STATUS_PENDING_CONFIRMATION : LocalMatch::STATUS_COMPLETED,
            'ended_at' => $match->ended_at ?: now(),
            'winner_team_id' => $winnerTeamId,
            'margin_type' => $marginType,
            'margin_value' => $marginValue,
            'balls_remaining' => $ballsRemaining,
            'result_text' => $resultText,
            'captain_a_confirmed_at' => null,
            'captain_b_confirmed_at' => null,
            'disputed_by_user_id' => null,
            'dispute_reason' => null,
            'disputed_at' => null,
        ]);

        if (! $pendingConfirmation && $match->tournament_id) {
            DB::transaction(function () use ($match) {
                $tournament = \App\Models\LocalTournament::find($match->tournament_id);
                if ($tournament) {
                    app(LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);
                }
            });
        }

        $fresh = $match->fresh();
        if ($fresh->winner_team_id || \App\Services\LocalTournamentKnockoutService::isKnockout($fresh->stage_type)) {
            try {
                app(\App\Services\LocalTournamentKnockoutService::class)->syncFromMatch($fresh);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Knockout advance failed', ['match_id' => $fresh->id, 'error' => $e->getMessage()]);
            }
        }
        app(OverlaySnapshotPublisher::class)->publish($fresh);

        return $fresh;
    }

    public function isTeamACaptain(LocalMatch $match, ?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $capA = (int) ($match->team_a_captain_id ?: $match->teamA?->captain_user_id);

        return $capA > 0 && (int) $user->id === $capA;
    }

    public function isTeamBCaptain(LocalMatch $match, ?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $capB = (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id);

        return $capB > 0 && (int) $user->id === $capB;
    }

    public function confirmByCaptain(LocalMatch $match, User $user): LocalMatch
    {
        return DB::transaction(function () use ($match, $user) {
            $locked = LocalMatch::with(['teamA', 'teamB'])->lockForUpdate()->findOrFail($match->id);

            if ($locked->status === LocalMatch::STATUS_COMPLETED) {
                return $locked;
            }

            if ($locked->status !== LocalMatch::STATUS_PENDING_CONFIRMATION) {
                throw ValidationException::withMessages(['status' => 'Match result is not pending confirmation.']);
            }

            $isA = $this->isTeamACaptain($locked, $user);
            $isB = $this->isTeamBCaptain($locked, $user);

            if (! $isA && ! $isB) {
                throw ValidationException::withMessages(['auth' => 'Only the two team captains can confirm the match result.']);
            }

            $updates = [];
            if ($isA && ! $locked->captain_a_confirmed_at) {
                $updates['captain_a_confirmed_at'] = now();
            }
            if ($isB && ! $locked->captain_b_confirmed_at) {
                $updates['captain_b_confirmed_at'] = now();
            }

            if (! empty($updates)) {
                $locked->update($updates);
                $locked->refresh();
            }

            if ($locked->captain_a_confirmed_at && $locked->captain_b_confirmed_at) {
                return $this->completeMatchIdempotently($locked);
            }

            return $locked;
        });
    }

    public function disputeByCaptain(LocalMatch $match, User $user, string $reason): LocalMatch
    {
        return DB::transaction(function () use ($match, $user, $reason) {
            $locked = LocalMatch::with(['teamA', 'teamB'])->lockForUpdate()->findOrFail($match->id);

            if ($locked->status !== LocalMatch::STATUS_PENDING_CONFIRMATION) {
                throw ValidationException::withMessages(['status' => 'Only a pending confirmation result can be disputed.']);
            }

            if (! $this->isTeamACaptain($locked, $user) && ! $this->isTeamBCaptain($locked, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only the two team captains can dispute the match result.']);
            }

            $locked->update([
                'status' => LocalMatch::STATUS_DISPUTED,
                'disputed_by_user_id' => $user->id,
                'dispute_reason' => trim($reason),
                'disputed_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function completeMatchIdempotently(LocalMatch $match): LocalMatch
    {
        return DB::transaction(function () use ($match) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if ($locked->status === LocalMatch::STATUS_DISPUTED) {
                return $locked;
            }

            if ($locked->status === LocalMatch::STATUS_COMPLETED && $locked->stats_applied_at !== null) {
                return $locked;
            }

            $locked->update([
                'status' => LocalMatch::STATUS_COMPLETED,
                'stats_applied_at' => now(),
            ]);

            $teamIds = array_values(array_filter([
                $locked->team_a_id ? (int) $locked->team_a_id : null,
                $locked->team_b_id ? (int) $locked->team_b_id : null,
            ]));
            if (! empty($teamIds)) {
                \App\Models\LocalTeam::whereIn('id', $teamIds)->increment('matches_played');
                if ($locked->winner_team_id && $locked->margin_type !== 'tie') {
                    $winnerId = (int) $locked->winner_team_id;
                    \App\Models\LocalTeam::where('id', $winnerId)->increment('matches_won');
                    $loserIds = array_values(array_diff($teamIds, [$winnerId]));
                    if (! empty($loserIds)) {
                        \App\Models\LocalTeam::whereIn('id', $loserIds)->increment('matches_lost');
                    }
                }
            }

            if ($locked->tournament_id) {
                $tournament = \App\Models\LocalTournament::find($locked->tournament_id);
                if ($tournament) {
                    app(LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);
                }
            }

            $fresh = $locked->fresh();
            app(OverlaySnapshotPublisher::class)->publish($fresh);

            return $fresh;
        });
    }

    /**
     * Unlock a completed match for post-completion editing.
     * ONLY Tournament Organiser or Co-Organiser may unlock; Scorers receive 403.
     */
    public function unlockCompletedMatch(LocalMatch $match, User $user, ?string $reason = null): LocalMatch
    {
        $role = $this->resolveMatchManagementRole($match, $user);
        abort_unless(in_array($role, ['organiser', 'co_organiser'], true), 403, 'Only the Tournament Organiser or Co-Organiser can unlock a completed match.');

        return DB::transaction(function () use ($match, $user, $role, $reason) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $before = ['is_edit_unlocked' => (bool) ($locked->is_edit_unlocked ?? false), 'status' => $locked->status];

            if (\Illuminate\Support\Facades\Schema::hasColumn('local_matches', 'is_edit_unlocked')) {
                $locked->update(['is_edit_unlocked' => true]);
            }

            \App\Models\LocalMatchAuditLog::create([
                'local_match_id' => $locked->id,
                'user_id' => $user->id,
                'role' => $role,
                'action' => 'match_unlock',
                'before_payload' => $before,
                'after_payload' => ['is_edit_unlocked' => true, 'status' => $locked->status],
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Re-lock a completed match after edits, write audit log, and deterministically rebuild standings.
     */
    public function relockCompletedMatch(LocalMatch $match, User $user, ?string $reason = null): LocalMatch
    {
        $role = $this->resolveMatchManagementRole($match, $user);
        abort_unless(in_array($role, ['organiser', 'co_organiser'], true), 403, 'Only the Tournament Organiser or Co-Organiser can re-lock a completed match.');

        return DB::transaction(function () use ($match, $user, $role, $reason) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $before = ['is_edit_unlocked' => (bool) ($locked->is_edit_unlocked ?? false), 'status' => $locked->status];

            if (\Illuminate\Support\Facades\Schema::hasColumn('local_matches', 'is_edit_unlocked')) {
                $locked->update(['is_edit_unlocked' => false]);
            }

            \App\Models\LocalMatchAuditLog::create([
                'local_match_id' => $locked->id,
                'user_id' => $user->id,
                'role' => $role,
                'action' => 'match_relock',
                'before_payload' => $before,
                'after_payload' => ['is_edit_unlocked' => false, 'status' => $locked->status],
                'reason' => $reason,
                'created_at' => now(),
            ]);

            if ($locked->tournament_id) {
                $tournament = \App\Models\LocalTournament::find($locked->tournament_id);
                if ($tournament) {
                    app(LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);
                }
            }

            $fresh = $locked->fresh();
            app(OverlaySnapshotPublisher::class)->publish($fresh);

            return $fresh;
        });
    }

    /**
     * Guard tournament match mutations against the Phase 1 lock rule.
     * Completed tournament matches cannot be edited unless unlocked by the organiser/co-organiser.
     */
    public function assertTournamentMatchEditable(LocalMatch $match, ?User $user = null): void
    {
        if (! $match->tournament_id) {
            return;
        }

        if ($match->status === LocalMatch::STATUS_COMPLETED && ! ($match->is_edit_unlocked ?? false)) {
            abort(403, 'Completed tournament match is locked. Only the Tournament Organiser can unlock it for edits.');
        }
    }

    private function resolveMatchManagementRole(LocalMatch $match, User $user): string
    {
        if ($match->tournament_id) {
            $tournament = \App\Models\LocalTournament::find($match->tournament_id);
            if ($tournament && (int) $tournament->organizer_id === (int) $user->id) {
                return 'organiser';
            }
            if ($tournament && \Illuminate\Support\Facades\Schema::hasTable('local_tournament_staff')) {
                $isCoOrg = $tournament->staff()
                    ->where('user_id', $user->id)
                    ->where('role', 'co_organiser')
                    ->exists();
                if ($isCoOrg) {
                    return 'co_organiser';
                }
            }
        } elseif ((int) $match->organizer_id === (int) $user->id) {
            return 'organiser';
        }

        return 'scorer';
    }

    public function lazyAutoConfirmIfElapsed(LocalMatch $match): LocalMatch
    {
        if (
            $match->status === LocalMatch::STATUS_PENDING_CONFIRMATION
            && $match->disputed_at === null
            && $match->ended_at !== null
            && $match->ended_at->lte(now()->subHours(6))
        ) {
            return $this->completeMatchIdempotently($match);
        }

        return $match;
    }

    public function autoConfirmElapsedMatches(): int
    {
        $candidates = LocalMatch::query()
            ->where('status', LocalMatch::STATUS_PENDING_CONFIRMATION)
            ->whereNull('disputed_at')
            ->whereNotNull('ended_at')
            ->where('ended_at', '<=', now()->subHours(6))
            ->get();

        $count = 0;
        foreach ($candidates as $match) {
            $before = $match->stats_applied_at;
            $updated = $this->completeMatchIdempotently($match);
            if ($before === null && $updated->stats_applied_at !== null) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Get locked Playing Squad member IDs for a team in a match, or null if not locked.
     *
     * @return array<int, int>|null
     */
    public function lockedPlayingSquadIds(LocalMatch $match, int $teamId): ?array
    {
        if (! $match->isChallenge() || ! $match->source_id) {
            return null;
        }

        $challenge = $match->challenge;
        $isTeamLockedOnChallenge = $challenge && (
            ((int) $challenge->challenger_team_id === $teamId && $challenge->challenger_squad_locked_at !== null)
            || ((int) $challenge->opponent_team_id === $teamId && $challenge->opponent_squad_locked_at !== null)
        );

        $query = TeamChallengeSquad::query()
            ->where('team_challenge_id', $match->source_id)
            ->where('local_team_id', $teamId)
            ->where('selection_type', TeamChallengeSquad::TYPE_FINAL)
            ->where('is_extra', false);

        if (! $isTeamLockedOnChallenge) {
            $query->whereNotNull('locked_at');
        }

        $ids = $query->pluck('local_team_member_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        return ! empty($ids) ? $ids : null;
    }

    /**
     * Check whether both teams have locked their Playing Squad of players_per_side.
     */
    public function areBothSquadsLocked(LocalMatch $match): bool
    {
        if (! $match->isChallenge() || ! $match->source_id) {
            return true;
        }

        $challenge = $match->challenge;
        if (! $challenge) {
            return true;
        }

        if (! $challenge->challenger_squad_locked_at || ! $challenge->opponent_squad_locked_at) {
            return false;
        }

        $required = (int) ($challenge->players_per_side ?: $match->players_per_side ?: 11);
        $teamAIds = $this->lockedPlayingSquadIds($match, (int) $match->team_a_id) ?? [];
        $teamBIds = $this->lockedPlayingSquadIds($match, (int) $match->team_b_id) ?? [];

        return count($teamAIds) === $required && count($teamBIds) === $required;
    }

    /**
     * Build eligible Man of the Match player groups ordered by team.
     *
     * Uses locked Playing Squad (respecting players_per_side) and falls back
     * to scorecard participants only for legacy matches without a locked squad.
     *
     * @return array{
     *     groups: array<int, array{team_id: int, team_name: string, players: array<int, array{id: int, name: string, is_verified: bool, user_id: ?int}>, source: string}>,
     *     valid_member_ids: array<int, int>,
     *     used_legacy_fallback: bool,
     *     missing_locked_squad: bool
     * }
     */
    public function manOfMatchEligibleSquadGroups(LocalMatch $match): array
    {
        $match->loadMissing(['teamA', 'teamB']);

        $playersPerSide = max(1, (int) ($match->players_per_side ?: 11));
        $teams = array_filter([
            $match->teamA ? ['id' => (int) $match->team_a_id, 'name' => $match->teamA->name] : null,
            $match->teamB ? ['id' => (int) $match->team_b_id, 'name' => $match->teamB->name] : null,
        ]);

        $scorecardMemberIds = null;
        $groups = [];
        $validMemberIds = [];
        $usedLegacyFallback = false;
        $missingLockedSquad = false;

        foreach ($teams as $team) {
            $teamId = $team['id'];
            $lockedIds = $this->lockedPlayingSquadIds($match, $teamId);

            if ($lockedIds !== null) {
                $eligibleIds = array_slice($lockedIds, 0, $playersPerSide);
                $source = 'locked_playing_squad';
            } else {
                if ($scorecardMemberIds === null) {
                    $scorecardMemberIds = LocalBall::query()
                        ->where('local_match_id', $match->id)
                        ->get([
                            'striker_member_id',
                            'non_striker_member_id',
                            'bowler_member_id',
                            'dismissed_member_id',
                            'fielder_member_id',
                        ])
                        ->flatMap(fn (LocalBall $b) => [
                            $b->striker_member_id,
                            $b->non_striker_member_id,
                            $b->bowler_member_id,
                            $b->dismissed_member_id,
                            $b->fielder_member_id,
                        ])
                        ->filter()
                        ->map(fn ($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
                }

                if (! empty($scorecardMemberIds)) {
                    $eligibleIds = LocalTeamMember::query()
                        ->where('local_team_id', $teamId)
                        ->whereIn('id', $scorecardMemberIds)
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                } else {
                    $eligibleIds = [];
                }

                if (! empty($eligibleIds)) {
                    $source = 'legacy_scorecard';
                    $usedLegacyFallback = true;
                } else {
                    $source = 'none';
                    $missingLockedSquad = true;
                }
            }

            $players = ! empty($eligibleIds)
                ? LocalTeamMember::with('user')
                    ->where('local_team_id', $teamId)
                    ->whereIn('id', $eligibleIds)
                    ->get()
                    ->map(function (LocalTeamMember $member): array {
                        $rawName = trim((string) ($member->player_name ?: ($member->user?->name ?? '')));
                        $cleanName = $rawName !== '' ? str_replace(' (Unverified)', '', $rawName) : 'Player';

                        return [
                            'id' => (int) $member->id,
                            'name' => $cleanName,
                            'is_verified' => (bool) ($member->user_id && $member->is_verified),
                            'user_id' => $member->user_id ? (int) $member->user_id : null,
                        ];
                    })
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                    ->values()
                    ->all()
                : [];

            foreach ($players as $pl) {
                $validMemberIds[] = $pl['id'];
            }

            $groups[] = [
                'team_id' => $teamId,
                'team_name' => $team['name'],
                'players' => $players,
                'source' => $source,
            ];
        }

        return [
            'groups' => $groups,
            'valid_member_ids' => array_values(array_unique($validMemberIds)),
            'used_legacy_fallback' => $usedLegacyFallback,
            'missing_locked_squad' => $missingLockedSquad,
        ];
    }

    /**
     * Build full innings-by-innings scorecard from LocalInning and LocalBall records.
     */
    public function buildScorecard(LocalMatch $match): array
    {
        $match->loadMissing(['teamA', 'teamB']);

        $innings = LocalInning::where('local_match_id', $match->id)
            ->orderBy('innings_number')
            ->get();

        if ($innings->isEmpty()) {
            return [];
        }

        $ballsByInning = LocalBall::where('local_match_id', $match->id)
            ->orderBy('ball_number')
            ->get()
            ->groupBy('innings_id');

        $memberIds = $ballsByInning->flatten(1)
            ->flatMap(fn (LocalBall $b) => [
                $b->striker_member_id,
                $b->non_striker_member_id,
                $b->bowler_member_id,
                $b->dismissed_member_id,
                $b->fielder_member_id,
            ])
            ->filter()
            ->unique()
            ->values();

        $members = $memberIds->isNotEmpty()
            ? LocalTeamMember::with('user')->whereIn('id', $memberIds)->get()->keyBy('id')
            : collect();

        $cleanName = function (?int $memberId, ?string $fallbackName = null) use ($members): string {
            if ($memberId && $members->has($memberId)) {
                $m = $members->get($memberId);
                return $m->player_name ?: ($m->user?->name ?? 'Player');
            }
            if ($fallbackName) {
                return str_replace(' (Unverified)', '', $fallbackName);
            }
            return 'Player';
        };

        $isVerifiedMember = function (?int $memberId) use ($members): bool {
            if ($memberId && $members->has($memberId)) {
                $m = $members->get($memberId);
                return (bool) ($m->user_id && $m->is_verified);
            }
            return false;
        };

        $teamName = function (?int $teamId) use ($match): string {
            if ($teamId && (int) $teamId === (int) $match->team_a_id) {
                return $match->teamA?->name ?? 'Team A';
            }
            if ($teamId && (int) $teamId === (int) $match->team_b_id) {
                return $match->teamB?->name ?? 'Team B';
            }
            return 'Team';
        };

        $result = [];

        foreach ($innings as $inning) {
            /** @var \Illuminate\Support\Collection<int, LocalBall> $balls */
            $balls = $ballsByInning->get($inning->id, collect());

            $batters = [];
            $bowlers = [];
            $bowlerOvers = [];
            $extras = ['wides' => 0, 'noballs' => 0, 'byes' => 0, 'legbyes' => 0, 'total' => 0];
            $fallOfWickets = [];

            $cumulativeRuns = 0;
            $cumulativeWickets = 0;
            $legalBallsCount = 0;

            $ensureBatter = function (string $key, string $name, bool $isVerified = false) use (&$batters): void {
                if (! isset($batters[$key])) {
                    $batters[$key] = [
                        'name' => $name,
                        'is_verified' => $isVerified,
                        'dismissal' => 'not out',
                        'runs' => 0,
                        'balls' => 0,
                        'fours' => 0,
                        'sixes' => 0,
                        'strike_rate' => '0.00',
                        'is_out' => false,
                    ];
                }
            };

            $ensureBowler = function (string $key, string $name, bool $isVerified = false) use (&$bowlers): void {
                if (! isset($bowlers[$key])) {
                    $bowlers[$key] = [
                        'name' => $name,
                        'is_verified' => $isVerified,
                        'legal_balls' => 0,
                        'overs' => '0.0',
                        'maidens' => 0,
                        'runs' => 0,
                        'wickets' => 0,
                        'economy' => '0.00',
                    ];
                }
            };

            foreach ($balls as $ball) {
                $strikerKey = $ball->striker_member_id ? 'm:' . $ball->striker_member_id : 'n:' . ($ball->striker_name ?: 'Striker');
                $nonStrikerKey = $ball->non_striker_member_id ? 'm:' . $ball->non_striker_member_id : 'n:' . ($ball->non_striker_name ?: 'Non-Striker');
                $bowlerKey = $ball->bowler_member_id ? 'm:' . $ball->bowler_member_id : 'n:' . ($ball->bowler_name ?: 'Bowler');

                $strikerName = $cleanName($ball->striker_member_id, $ball->striker_name);
                $nonStrikerName = $cleanName($ball->non_striker_member_id, $ball->non_striker_name);
                $bowlerName = $cleanName($ball->bowler_member_id, $ball->bowler_name);

                $ensureBatter($strikerKey, $strikerName, $isVerifiedMember($ball->striker_member_id));
                $ensureBatter($nonStrikerKey, $nonStrikerName, $isVerifiedMember($ball->non_striker_member_id));
                $ensureBowler($bowlerKey, $bowlerName, $isVerifiedMember($ball->bowler_member_id));

                $extraType = $ball->extra_type;
                $runs = (int) $ball->runs;
                $extraRuns = (int) $ball->extras;

                $cumulativeRuns += $runs + $extraRuns;

                // Batting stats
                if ($extraType !== 'wide') {
                    $batters[$strikerKey]['balls']++;
                }

                if ($extraType === null || $extraType === 'noball') {
                    $batters[$strikerKey]['runs'] += $runs;
                    if ($runs === 4) {
                        $batters[$strikerKey]['fours']++;
                    } elseif ($runs === 6) {
                        $batters[$strikerKey]['sixes']++;
                    }
                }

                // Extras breakup
                if ($extraType === 'wide') {
                    $w = $extraRuns + $runs;
                    $extras['wides'] += $w;
                    $extras['total'] += $w;
                } elseif ($extraType === 'noball') {
                    $extras['noballs'] += $extraRuns;
                    $extras['total'] += $extraRuns;
                } elseif ($extraType === 'bye') {
                    $extras['byes'] += $runs;
                    $extras['total'] += $runs;
                } elseif ($extraType === 'legbye') {
                    $extras['legbyes'] += $runs;
                    $extras['total'] += $runs;
                }

                // Bowling stats
                $isLegal = ! in_array($extraType, ['wide', 'noball'], true);
                if ($isLegal) {
                    $bowlers[$bowlerKey]['legal_balls']++;
                    $legalBallsCount++;
                }

                $bowlerConceded = in_array($extraType, ['bye', 'legbye'], true) ? 0 : ($runs + $extraRuns);
                $bowlers[$bowlerKey]['runs'] += $bowlerConceded;

                $overIdx = (int) $ball->over_number;
                if (! isset($bowlerOvers[$bowlerKey][$overIdx])) {
                    $bowlerOvers[$bowlerKey][$overIdx] = ['legal_balls' => 0, 'runs' => 0];
                }
                if ($isLegal) {
                    $bowlerOvers[$bowlerKey][$overIdx]['legal_balls']++;
                }
                $bowlerOvers[$bowlerKey][$overIdx]['runs'] += $bowlerConceded;

                // Wicket & Fall of Wickets
                if ($ball->is_wicket) {
                    $cumulativeWickets++;

                    $dismissedKey = $ball->dismissed_member_id
                        ? 'm:' . $ball->dismissed_member_id
                        : $strikerKey;
                    $dismissedName = $cleanName(
                        $ball->dismissed_member_id ?? $ball->striker_member_id,
                        $ball->dismissed_member_id === $ball->non_striker_member_id ? $ball->non_striker_name : $ball->striker_name
                    );
                    $ensureBatter($dismissedKey, $dismissedName, $isVerifiedMember($ball->dismissed_member_id ?? $ball->striker_member_id));

                    $fielderName = $ball->fielder_member_id ? $cleanName($ball->fielder_member_id) : null;
                    $wt = $ball->wicket_type ?? 'Out';
                    $dismissalText = match ($wt) {
                        'Bowled' => "b {$bowlerName}",
                        'Caught' => $fielderName ? "c {$fielderName} b {$bowlerName}" : "c & b {$bowlerName}",
                        'LBW' => "lbw b {$bowlerName}",
                        'Stumped' => $fielderName ? "st {$fielderName} b {$bowlerName}" : "st b {$bowlerName}",
                        'Hit Wicket' => "hit wicket b {$bowlerName}",
                        'Run Out' => $fielderName ? "run out ({$fielderName})" : 'run out',
                        default => strtolower($wt),
                    };

                    $batters[$dismissedKey]['dismissal'] = $dismissalText;
                    $batters[$dismissedKey]['is_out'] = true;

                    if ($wt !== 'Run Out') {
                        $bowlers[$bowlerKey]['wickets']++;
                    }

                    $fowOver = intdiv($legalBallsCount, 6) . '.' . ($legalBallsCount % 6);
                    $fallOfWickets[] = [
                        'wicket_number' => $cumulativeWickets,
                        'score' => "{$cumulativeRuns}-{$cumulativeWickets}",
                        'batter_name' => $dismissedName,
                        'over' => $fowOver,
                    ];
                }
            }

            // Finalize batting strike rates
            foreach ($batters as &$b) {
                $b['strike_rate'] = $b['balls'] > 0
                    ? number_format(($b['runs'] / $b['balls']) * 100, 2)
                    : '0.00';
            }
            unset($b);

            // Finalize bowling overs, maidens, economy
            foreach ($bowlers as $key => &$bw) {
                $lb = $bw['legal_balls'];
                $bw['overs'] = intdiv($lb, 6) . '.' . ($lb % 6);
                $bw['economy'] = $lb > 0
                    ? number_format($bw['runs'] / ($lb / 6), 2)
                    : '0.00';

                $maidens = 0;
                foreach ($bowlerOvers[$key] ?? [] as $ov) {
                    if ($ov['legal_balls'] >= 6 && $ov['runs'] === 0) {
                        $maidens++;
                    }
                }
                $bw['maidens'] = $maidens;
            }
            unset($bw);

            $yetToBat = [];
            $lockedBattingIds = $this->lockedPlayingSquadIds($match, (int) $inning->batting_team_id);
            if ($lockedBattingIds !== null) {
                $battedMemberIds = $balls->flatMap(fn (LocalBall $b) => [$b->striker_member_id, $b->non_striker_member_id])
                    ->filter()
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->all();

                $yetToBatIds = array_values(array_diff($lockedBattingIds, $battedMemberIds));
                if (! empty($yetToBatIds)) {
                    $yetToBatMembers = LocalTeamMember::with('user')
                        ->whereIn('id', $yetToBatIds)
                        ->orderBy('id')
                        ->get();
                    foreach ($yetToBatMembers as $ytb) {
                        $yetToBat[] = $ytb->player_name ?: ($ytb->user?->name ?? 'Player');
                    }
                }
            }

            $result[] = [
                'id' => $inning->id,
                'innings_number' => (int) $inning->innings_number,
                'batting_team_id' => (int) $inning->batting_team_id,
                'bowling_team_id' => (int) $inning->bowling_team_id,
                'batting_team_name' => $teamName((int) $inning->batting_team_id),
                'bowling_team_name' => $teamName((int) $inning->bowling_team_id),
                'total_runs' => (int) $inning->total_runs,
                'wickets' => (int) $inning->wickets,
                'legal_balls' => (int) $inning->legal_balls,
                'overs_display' => $inning->overs_display,
                'target_runs' => $inning->target_runs !== null ? (int) $inning->target_runs : null,
                'status' => $inning->status,
                'batting' => array_values($batters),
                'yet_to_bat' => $yetToBat,
                'bowling' => array_values($bowlers),
                'extras' => $extras,
                'fall_of_wickets' => $fallOfWickets,
            ];
        }

        return $result;
    }
}
