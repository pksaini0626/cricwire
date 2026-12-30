<?php

namespace App\Services;

use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalMatchStatusHistory;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MatchTimingService
{
    private const TERMINAL_STATUSES = [
        LocalMatch::STATUS_COMPLETED,
        LocalMatch::STATUS_CANCELLED,
        LocalMatch::STATUS_ABANDONED,
        LocalMatch::STATUS_NO_RESULT,
        LocalMatch::STATUS_WALKOVER,
        LocalMatch::STATUS_EXPIRED,
    ];

    private const PRE_START_STATUSES = [
        LocalMatch::STATUS_VENUE_PENDING,
        LocalMatch::STATUS_SCHEDULED,
    ];

    public function __construct(private readonly LocalCricketNrrService $nrr)
    {
    }

    public function canDelayUpdate(User $user, LocalMatch $match): bool
    {
        return $this->canOrganise($match, $user) || $this->isCreator($match, $user) || $this->isScorer($match, $user);
    }

    public function canStartLate(User $user, LocalMatch $match): bool
    {
        return $this->isScorer($match, $user);
    }

    public function canInterruptOrResume(User $user, LocalMatch $match): bool
    {
        return $this->isScorer($match, $user);
    }

    public function canReduceOvers(User $user, LocalMatch $match): bool
    {
        return $this->canOrganise($match, $user) || $this->isCreator($match, $user) || $this->isScorer($match, $user);
    }

    public function canSetRevisedTarget(User $user, LocalMatch $match): bool
    {
        return $this->canReduceOvers($user, $match);
    }

    public function canRescheduleDirect(User $user, LocalMatch $match): bool
    {
        if ($match->isChallenge()) {
            return false;
        }

        return $match->isTournament()
            ? $this->canOrganise($match, $user)
            : ($this->canOrganise($match, $user) || $this->isCreator($match, $user));
    }

    public function canProposeChange(User $user, LocalMatch $match): bool
    {
        return $match->isChallenge() && $this->isCaptain($match, $user);
    }

    public function canMarkAbandoned(User $user, LocalMatch $match): bool
    {
        return $match->isTournament()
            ? $this->canOrganise($match, $user)
            : (!$match->isChallenge() && ($this->canOrganise($match, $user) || $this->isCreator($match, $user)));
    }

    public function canMarkNoResult(User $user, LocalMatch $match): bool
    {
        return $this->canMarkAbandoned($user, $match);
    }

    public function canMarkWalkover(User $user, LocalMatch $match): bool
    {
        return $match->isChallenge()
            ? false
            : $this->canMarkAbandoned($user, $match);
    }

    public function canCancel(User $user, LocalMatch $match): bool
    {
        if ($match->isChallenge()) {
            return $this->canOrganise($match, $user) || $this->isCreator($match, $user) || $this->isCaptain($match, $user);
        }

        return $match->isTournament()
            ? $this->canOrganise($match, $user)
            : ($this->canOrganise($match, $user) || $this->isCreator($match, $user));
    }

    public function walkoverAvailableAt(LocalMatch $match): ?Carbon
    {
        return $match->scheduled_at?->copy()->addMinutes(30);
    }

    public function isWalkoverAvailable(LocalMatch $match): bool
    {
        $availableAt = $this->walkoverAvailableAt($match);

        return $availableAt !== null && $availableAt->isPast();
    }

    public function uiPermissions(User $user, LocalMatch $match): array
    {
        return [
            'delay_update' => $this->canDelayUpdate($user, $match),
            'start_late' => $this->canStartLate($user, $match),
            'interrupt' => $this->canInterruptOrResume($user, $match) && $match->status === LocalMatch::STATUS_LIVE,
            'resume' => $this->canInterruptOrResume($user, $match) && $match->status === LocalMatch::STATUS_INTERRUPTED,
            'reduce_overs' => $this->canReduceOvers($user, $match),
            'revised_target' => $this->canSetRevisedTarget($user, $match),
            'reschedule_direct' => $this->canRescheduleDirect($user, $match),
            'propose_change' => $this->canProposeChange($user, $match),
            'abandon' => $this->canMarkAbandoned($user, $match),
            'no_result' => $this->canMarkNoResult($user, $match),
            'walkover' => $this->canMarkWalkover($user, $match),
            'cancel' => $this->canCancel($user, $match),
            'assign_scorer' => $this->canOrganise($match, $user) || $this->isCreator($match, $user) || $this->isCaptain($match, $user),
        ];
    }

    public function recordDelayUpdate(LocalMatch $match, User $actor, array $data): LocalMatchStatusHistory
    {
        if (! $this->canOrganise($match, $actor) && ! $this->isScorer($match, $actor) && ! $this->isCreator($match, $actor)) {
            throw new AuthorizationException('Only the organiser, creator or assigned scorer can post a delay update.');
        }

        $reason = $this->normaliseDelayReason($data['delay_reason'] ?? null);
        $note = $this->nullableText($data['delay_note'] ?? null);
        $expected = $this->nullableDateTime($data['expected_next_update_at'] ?? null);

        if ($reason === null && $note === null && $expected === null) {
            throw ValidationException::withMessages(['delay_reason' => 'Provide a delay reason, a note or an expected next update time.']);
        }

        return DB::transaction(function () use ($match, $actor, $reason, $note, $expected) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertNotTerminal($locked);

            $oldStatus = $locked->status;
            $locked->fill([
                'delay_reason' => $reason,
                'delay_note' => $note,
                'expected_next_update_at' => $expected,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, $oldStatus, 'delay_update', $reason, $note, $actor, [
                'expected_next_update_at' => $expected?->toDateTimeString(),
            ]);

            $label = $this->delayReasonLabel($reason);
            $body = 'Match update: '.($label ?: 'status update').($note ? ' - '.$note : '')
                .($expected ? ' (next update by '.$expected->format('d M, h:i A').')' : '');

            $this->notify($locked, $this->stakeholderIds($locked), 'local_match_delay_update', 'Delay update', $body);

            return $history;
        });
    }

    public function recordToss(LocalMatch $match, User $actor, int $winnerTeamId, string $decision, ?string $note = null): LocalMatchStatusHistory
    {
        if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor) && ! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the organiser, creator or assigned scorer can record the toss.');
        }

        if (! in_array($decision, ['bat', 'bowl'], true)) {
            throw ValidationException::withMessages(['toss_decision' => 'Toss decision must be bat or bowl.']);
        }

        if (! in_array((int) $winnerTeamId, [(int) $match->team_a_id, (int) $match->team_b_id], true)) {
            throw ValidationException::withMessages(['toss_winner_team_id' => 'Toss winner must be one of the two match teams.']);
        }

        return DB::transaction(function () use ($match, $actor, $winnerTeamId, $decision, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if ($this->hasStarted($locked)) {
                throw ValidationException::withMessages(['toss' => 'Cannot record the toss after the match has started.']);
            }

            if ($locked->toss_status === LocalMatch::TOSS_COMPLETED) {
                throw ValidationException::withMessages(['toss' => 'The toss is already recorded.']);
            }

            $oldStatus = $locked->status;

            $locked->fill([
                'toss_status' => LocalMatch::TOSS_COMPLETED,
                'toss_winner_team_id' => $winnerTeamId,
                'toss_decision' => $decision,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            return $this->writeHistory($locked, $oldStatus, $oldStatus, 'toss_completed', null, $note, $actor, [
                'toss_winner_team_id' => $winnerTeamId,
                'toss_decision' => $decision,
                'toss_stays_saved' => true,
            ]);
        });
    }

    public function startMatchLate(LocalMatch $match, User $actor): LocalMatchStatusHistory
    {
        if (! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the assigned scorer can start the match.');
        }

        return DB::transaction(function () use ($match, $actor) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if (! in_array($locked->status, self::PRE_START_STATUSES, true) || $locked->actual_start_at !== null) {
                throw ValidationException::withMessages(['status' => 'Only a scheduled match that has not started can be started late.']);
            }

            $tz = config('app.timezone', 'Asia/Kolkata');
            if ($locked->scheduled_at !== null && ! $locked->scheduled_at->copy()->timezone($tz)->isSameDay(now($tz))) {
                throw ValidationException::withMessages(['status' => 'A match can only be started late on its scheduled day.']);
            }

            if ($locked->toss_status !== LocalMatch::TOSS_COMPLETED) {
                throw ValidationException::withMessages(['toss' => 'Record the toss before starting the match.']);
            }

            $oldStatus = $locked->status;

            // Scheduled time is never overwritten; actual start is stored separately.
            $locked->fill([
                'status' => LocalMatch::STATUS_LIVE,
                'actual_start_at' => now(),
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_LIVE, 'start_late', null, null, $actor, [
                'actual_start_at' => $locked->actual_start_at?->toDateTimeString(),
                'scheduled_at' => $locked->scheduled_at?->toDateTimeString(),
            ]);

            $this->notify($locked, $this->stakeholderIds($locked), 'local_match_started', 'Match started', 'The match has started late.');

            return $history;
        });
    }

    public function interruptMatch(
        LocalMatch $match,
        User $actor,
        ?string $reason = null,
        ?string $note = null,
        CarbonInterface|string|null $expectedNextUpdateAt = null
    ): LocalMatchStatusHistory {
        if (! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the assigned scorer can interrupt play.');
        }

        $reason = $this->normaliseDelayReason($reason);
        $note = $this->nullableText($note);
        $expected = $this->nullableDateTime($expectedNextUpdateAt);

        return DB::transaction(function () use ($match, $actor, $reason, $note, $expected) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if ($locked->status !== LocalMatch::STATUS_LIVE) {
                throw ValidationException::withMessages(['status' => 'Only a live match can be interrupted.']);
            }

            $oldStatus = $locked->status;

            $locked->fill([
                'status' => LocalMatch::STATUS_INTERRUPTED,
                'delay_reason' => $reason,
                'delay_note' => $note,
                'expected_next_update_at' => $expected,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_INTERRUPTED, 'interrupt', $reason, $note, $actor, [
                'expected_next_update_at' => $expected?->toDateTimeString(),
            ]);

            $label = $this->delayReasonLabel($reason);
            $this->notify(
                $locked,
                $this->stakeholderIds($locked),
                'local_match_interrupted',
                'Play interrupted',
                'Play has been interrupted'.($label ? ': '.$label : '').($note ? ' - '.$note : '')
            );

            return $history;
        });
    }

    public function resumeMatch(LocalMatch $match, User $actor, ?string $note = null): LocalMatchStatusHistory
    {
        if (! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the assigned scorer can resume play.');
        }

        return DB::transaction(function () use ($match, $actor, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if ($locked->status !== LocalMatch::STATUS_INTERRUPTED) {
                throw ValidationException::withMessages(['status' => 'Only an interrupted match can be resumed.']);
            }

            $oldStatus = $locked->status;

            $locked->fill([
                'status' => LocalMatch::STATUS_LIVE,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_LIVE, 'resume', null, $this->nullableText($note), $actor);

            $this->notify($locked, $this->stakeholderIds($locked), 'local_match_resumed', 'Play resumed', 'Play has resumed.');

            return $history;
        });
    }

    public function reduceOvers(LocalMatch $match, User $actor, int|float|string $newOvers, ?string $reason = null): LocalMatchStatusHistory
    {
        if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor) && ! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the organiser, creator or assigned scorer can reduce overs.');
        }

        if (! is_numeric($newOvers) || (float) $newOvers <= 0 || floor((float) $newOvers) != (float) $newOvers) {
            throw ValidationException::withMessages(['overs' => 'New overs must be a positive whole number.']);
        }

        $newOvers = (int) $newOvers;
        $newBalls = $newOvers * 6;

        return DB::transaction(function () use ($match, $actor, $newOvers, $newBalls, $reason) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertNotTerminal($locked);

            $firstInnings = LocalInning::where('local_match_id', $locked->id)
                ->where('innings_number', 1)
                ->first();
            $secondInnings = LocalInning::where('local_match_id', $locked->id)
                ->where('innings_number', 2)
                ->first();

            $started = $this->hasStarted($locked);

            if ($secondInnings !== null) {
                throw ValidationException::withMessages(['overs' => 'Overs cannot be reduced once the second innings has started.']);
            }

            if ($started && ! in_array($locked->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INTERRUPTED], true)) {
                throw ValidationException::withMessages(['overs' => 'Overs can only be reduced before the start or during the first innings.']);
            }

            $oldOvers = $locked->overs !== null ? (float) $locked->overs : null;
            $oldMaxOvers = $locked->max_overs !== null ? (float) $locked->max_overs : null;
            $currentQuota = $oldMaxOvers ?: $oldOvers;

            if ($currentQuota !== null && $newOvers >= $currentQuota) {
                throw ValidationException::withMessages(['overs' => 'New overs must be less than the current match overs.']);
            }

            if ($firstInnings !== null && $newBalls < (int) $firstInnings->legal_balls) {
                throw ValidationException::withMessages(['overs' => 'New overs cannot be less than the overs already bowled.']);
            }

            $oldStatus = $locked->status;

            $locked->fill([
                'overs' => $newOvers,
                'max_overs' => $newOvers,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, $oldStatus, 'reduce_overs', $this->nullableText($reason), null, $actor, [
                'old_overs' => $oldOvers,
                'old_max_overs' => $oldMaxOvers,
                'new_overs' => $newOvers,
                'before_start' => ! $started,
            ]);

            $this->notify(
                $locked,
                $this->stakeholderIds($locked),
                'local_match_overs_reduced',
                'Overs reduced',
                'Match overs reduced to '.$newOvers.'.'
            );

            return $history;
        });
    }

    public function setRevisedTarget(LocalMatch $match, User $actor, int $targetRuns, string $reason): LocalMatchStatusHistory
    {
        if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor) && ! $this->isScorer($match, $actor)) {
            throw new AuthorizationException('Only the organiser, creator or assigned scorer can set a revised target.');
        }

        if ($targetRuns < 1) {
            throw ValidationException::withMessages(['target_runs' => 'Revised target must be at least 1 run.']);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required for a revised target.']);
        }

        return DB::transaction(function () use ($match, $actor, $targetRuns, $reason) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);

            if (! in_array($locked->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INTERRUPTED], true)) {
                throw ValidationException::withMessages(['status' => 'A revised target can only be set while the match is underway.']);
            }

            $secondInnings = LocalInning::where('local_match_id', $locked->id)
                ->where('innings_number', 2)
                ->first();

            if ($secondInnings === null) {
                throw ValidationException::withMessages(['target_runs' => 'A revised target can only be set in the second innings.']);
            }

            $oldTarget = $secondInnings->target_runs;
            $oldStatus = $locked->status;

            $locked->fill([
                'revised_target_runs' => $targetRuns,
                'last_status_updated_by_user_id' => $actor->id,
                'last_status_updated_at' => now(),
            ])->save();

            $secondInnings->fill(['target_runs' => $targetRuns])->save();

            $history = $this->writeHistory($locked, $oldStatus, $oldStatus, 'revised_target', $reason, null, $actor, [
                'old_target_runs' => $oldTarget,
                'new_target_runs' => $targetRuns,
            ]);

            $this->notify(
                $locked,
                $this->stakeholderIds($locked),
                'local_match_revised_target',
                'Revised target',
                'The second innings target is now '.$targetRuns.'. Reason: '.$reason
            );

            return $history;
        });
    }

    public function rescheduleMatch(
        LocalMatch $match,
        User $actor,
        CarbonInterface|string $newScheduledAt,
        ?string $reason = null,
        ?string $note = null,
        CarbonInterface|string|null $newReportingAt = null
    ): LocalMatchStatusHistory {
        if ($match->isTournament()) {
            if (! $this->canOrganise($match, $actor)) {
                throw new AuthorizationException('Only the tournament organiser can reschedule a tournament match.');
            }
        } elseif ($match->isChallenge()) {
            throw new AuthorizationException('A challenge match can only be rescheduled when one captain proposes and the other captain accepts.');
        } elseif (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor)) {
            throw new AuthorizationException('Only the organiser or creator can reschedule this match.');
        }

        $newAt = $this->nullableDateTime($newScheduledAt);
        if ($newAt === null || $newAt->isPast()) {
            throw ValidationException::withMessages(['scheduled_at' => 'The new schedule must be a future date and time.']);
        }

        $reportingAt = $this->nullableDateTime($newReportingAt);

        return DB::transaction(function () use ($match, $actor, $newAt, $reason, $note, $reportingAt) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertReschedulable($locked);

            return $this->applyReschedule($locked, $actor, $newAt, $reason, $note, $reportingAt);
        });
    }

    public function markAbandoned(LocalMatch $match, User $actor, string $reason, ?string $note = null): LocalMatchStatusHistory
    {
        $this->authorizeDirectEnd($match, $actor, 'abandon');

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'An abandon reason is required.']);
        }

        return DB::transaction(function () use ($match, $actor, $reason, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertCanEnd($locked);

            return $this->applyAbandon($locked, $actor, $reason, $note);
        });
    }

    public function markNoResult(LocalMatch $match, User $actor, string $reason, ?string $note = null): LocalMatchStatusHistory
    {
        $this->authorizeDirectEnd($match, $actor, 'no_result');

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A no result reason is required.']);
        }

        return DB::transaction(function () use ($match, $actor, $reason, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertCanEnd($locked);

            return $this->applyNoResult($locked, $actor, $reason, $note);
        });
    }

    public function markWalkover(
        LocalMatch $match,
        User $actor,
        int $presentTeamId,
        string $reason,
        ?string $note = null
    ): LocalMatchStatusHistory {
        if ($match->isTournament()) {
            if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor)) {
                throw new AuthorizationException('Only the organiser or creator can mark a tournament walkover.');
            }
        } elseif ($match->isChallenge()) {
            throw new AuthorizationException('A challenge walkover must be proposed by one captain and accepted by the other captain or confirmed by the organiser or creator.');
        } elseif (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor)) {
            throw new AuthorizationException('Only the organiser or creator can mark a walkover.');
        }

        if (! in_array($presentTeamId, [(int) $match->team_a_id, (int) $match->team_b_id], true)) {
            throw ValidationException::withMessages(['present_team_id' => 'The present team must be one of the two match teams.']);
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A walkover reason is required.']);
        }

        return DB::transaction(function () use ($match, $actor, $presentTeamId, $reason, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertCanEnd($locked);

            return $this->applyWalkover($locked, $actor, $presentTeamId, $reason, $note);
        });
    }

    public function cancelMatch(LocalMatch $match, User $actor, string $reason, ?string $note = null): LocalMatchStatusHistory
    {
        if ($match->isTournament()) {
            if (! $this->canOrganise($match, $actor)) {
                throw new AuthorizationException('Only the tournament organiser can cancel a tournament match.');
            }
        } elseif ($match->isChallenge()) {
            if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor) && ! $this->isCaptain($match, $actor)) {
                throw new AuthorizationException('Only the organiser, creator or a captain can cancel a challenge match.');
            }
        } elseif (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor)) {
            throw new AuthorizationException('Only the organiser or creator can cancel this match.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A cancellation reason is required.']);
        }

        return DB::transaction(function () use ($match, $actor, $reason, $note) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertCanEnd($locked);

            return $this->applyCancel($locked, $actor, $reason, $note);
        });
    }

    public function expireMatch(LocalMatch $match, ?User $actor = null, ?string $reason = null): LocalMatchStatusHistory
    {
        return DB::transaction(function () use ($match, $actor, $reason) {
            $locked = LocalMatch::lockForUpdate()->findOrFail($match->id);
            $this->assertNotTerminal($locked);

            $oldStatus = $locked->status;

            $locked->fill([
                'status' => LocalMatch::STATUS_EXPIRED,
                'ended_at' => now(),
                'last_status_updated_by_user_id' => $actor?->id,
                'last_status_updated_at' => now(),
            ])->save();

            $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_EXPIRED, 'expire', $this->nullableText($reason), null, $actor);

            $this->recalculateIfTournament($locked);
            $this->notify($locked, $this->stakeholderIds($locked), 'local_match_expired', 'Match expired', 'This match has expired.');

            return $history;
        });
    }

    /**
     * Matches with no ball bowled are closed 7 days after their scheduled time.
     * Friendly/challenge matches expire; tournament matches stay in closure pending for the organiser.
     *
     * @return array{expired: int, closure_pending: int}
     */
    public function closeStaleMatches(): array
    {
        $cutoff = now()->subDays(7);
        $result = ['expired' => 0, 'closure_pending' => 0];

        $matches = LocalMatch::query()
            ->whereIn('status', self::PRE_START_STATUSES)
            ->whereNull('actual_start_at')
            ->whereNull('ended_at')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<', $cutoff)
            ->whereDoesntHave('innings')
            ->orderBy('id')
            ->get();

        foreach ($matches as $match) {
            try {
                if ($match->isTournament()) {
                    if ($match->closure_pending_at === null) {
                        $match->forceFill(['closure_pending_at' => now()])->save();
                        $result['closure_pending']++;
                    }
                    continue;
                }

                if ($match->closure_pending_at !== null) {
                    continue;
                }

                $this->expireMatch($match, null, 'No ball bowled within 7 days of the scheduled start time.');
                $result['expired']++;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Match auto-close skipped', [
                    'match_id' => $match->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    public function proposeChange(LocalMatch $match, User $actor, string $type, array $data = []): LocalMatchChangeRequest
    {
        if (! $match->isChallenge()) {
            throw ValidationException::withMessages(['type' => 'Captain proposals are only for challenge matches.']);
        }

        if (! $this->isCaptain($match, $actor)) {
            throw new AuthorizationException('Only a team captain can propose a change for a challenge match.');
        }

        if (! in_array($type, [
            LocalMatchChangeRequest::TYPE_RESCHEDULE,
            LocalMatchChangeRequest::TYPE_ABANDON,
            LocalMatchChangeRequest::TYPE_NO_RESULT,
            LocalMatchChangeRequest::TYPE_WALKOVER,
        ], true)) {
            throw ValidationException::withMessages(['type' => 'Unsupported proposal type.']);
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A reason is required.']);
        }

        $payload = [
            'local_match_id' => $match->id,
            'type' => $type,
            'reason' => $reason,
            'requested_by' => $actor->id,
            'status' => LocalMatchChangeRequest::STATUS_PENDING,
        ];

        $this->assertCanEnd($match);

        if ($type === LocalMatchChangeRequest::TYPE_RESCHEDULE) {
            $this->assertReschedulable($match);
            $date = $data['proposed_date'] ?? null;
            $time = $data['proposed_time'] ?? null;
            if (! $date || ! $time) {
                throw ValidationException::withMessages(['proposed_date' => 'A proposed date and time are required.']);
            }
            $proposedAt = Carbon::parse($date.' '.$time, config('app.timezone', 'Asia/Kolkata'));
            if ($proposedAt->isPast()) {
                throw ValidationException::withMessages(['proposed_date' => 'The proposed date and time must be in the future.']);
            }
            $payload['proposed_date'] = $proposedAt->toDateString();
            $payload['proposed_time'] = $proposedAt->format('H:i');
        }

        if ($type === LocalMatchChangeRequest::TYPE_WALKOVER) {
            $presentTeamId = (int) ($data['present_team_id'] ?? 0);
            if (! in_array($presentTeamId, [(int) $match->team_a_id, (int) $match->team_b_id], true)) {
                throw ValidationException::withMessages(['present_team_id' => 'The present team must be one of the two match teams.']);
            }
            $payload['proposed_present_team_id'] = $presentTeamId;
        }

        $duplicate = LocalMatchChangeRequest::where('local_match_id', $match->id)
            ->where('type', $type)
            ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
            ->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['type' => 'A pending proposal of this type already exists.']);
        }

        $request = LocalMatchChangeRequest::create($payload);

        $otherCaptainIds = array_diff(
            array_filter([
                (int) ($match->team_a_captain_id ?: $match->teamA?->captain_user_id),
                (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id),
            ]),
            [(int) $actor->id]
        );

        $recipients = collect($otherCaptainIds)
            ->merge($this->organiserAndCreatorIds($match))
            ->unique()
            ->values();

        $this->notify($match, $recipients, 'local_match_change_proposed', 'Change proposed', 'A captain proposed: '.str_replace('_', ' ', $type).'. Reason: '.$reason);

        return $request;
    }

    public function acceptChangeProposal(LocalMatchChangeRequest $request, User $actor, ?string $note = null): LocalMatchChangeRequest
    {
        $match = LocalMatch::findOrFail($request->local_match_id);

        if ($request->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['status' => 'This proposal has already been reviewed.']);
        }

        if (! $match->isChallenge()) {
            throw ValidationException::withMessages(['type' => 'Only challenge proposals can be accepted here.']);
        }

        $requesterIsCaptain = $this->isCaptain($match, $actor) && (int) $actor->id === (int) $request->requested_by;

        if ($request->type === LocalMatchChangeRequest::TYPE_WALKOVER) {
            $canConfirm = $this->isOtherCaptain($match, $actor, (int) $request->requested_by)
                || $this->canOrganise($match, $actor)
                || $this->isCreator($match, $actor);
            if (! $canConfirm) {
                throw new AuthorizationException('Only the other captain, organiser or creator can confirm a walkover.');
            }
        } else {
            if ($requesterIsCaptain || ! $this->isOtherCaptain($match, $actor, (int) $request->requested_by)) {
                throw new AuthorizationException('Only the other team captain can accept this proposal.');
            }
        }

        return DB::transaction(function () use ($request, $actor, $note) {
            $locked = LocalMatchChangeRequest::lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== LocalMatchChangeRequest::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This proposal has already been reviewed.']);
            }

            $lockedMatch = LocalMatch::lockForUpdate()->findOrFail($locked->local_match_id);
            $this->assertCanEnd($lockedMatch);

            if ($locked->type === LocalMatchChangeRequest::TYPE_RESCHEDULE) {
                $this->assertReschedulable($lockedMatch);
                $proposedAt = Carbon::parse(
                    $locked->proposed_date->toDateString().' '.$locked->proposed_time,
                    config('app.timezone', 'Asia/Kolkata')
                );
                if ($proposedAt->isPast()) {
                    throw ValidationException::withMessages(['proposed_date' => 'The proposed date and time is no longer in the future.']);
                }
                $this->applyReschedule($lockedMatch, $actor, $proposedAt, $locked->reason, $note, null);
            } elseif ($locked->type === LocalMatchChangeRequest::TYPE_ABANDON) {
                $this->applyAbandon($lockedMatch, $actor, $locked->reason, $note);
            } elseif ($locked->type === LocalMatchChangeRequest::TYPE_NO_RESULT) {
                $this->applyNoResult($lockedMatch, $actor, $locked->reason, $note);
            } elseif ($locked->type === LocalMatchChangeRequest::TYPE_WALKOVER) {
                $this->applyWalkover($lockedMatch, $actor, (int) $locked->proposed_present_team_id, $locked->reason, $note);
            }

            $locked->fill([
                'status' => LocalMatchChangeRequest::STATUS_APPROVED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->notify(
                $lockedMatch,
                collect([(int) $locked->requested_by])->merge($this->stakeholderIds($lockedMatch))->unique(),
                'local_match_change_accepted',
                'Proposal accepted',
                'The '.str_replace('_', ' ', $locked->type).' proposal was accepted.'
            );

            return $locked;
        });
    }

    public function rejectChangeProposal(LocalMatchChangeRequest $request, User $actor, ?string $note = null): LocalMatchChangeRequest
    {
        $match = LocalMatch::findOrFail($request->local_match_id);

        if ($request->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            throw ValidationException::withMessages(['status' => 'This proposal has already been reviewed.']);
        }

        $canReject = $this->isOtherCaptain($match, $actor, (int) $request->requested_by)
            || $this->canOrganise($match, $actor)
            || $this->isCreator($match, $actor);
        if (! $canReject) {
            throw new AuthorizationException('Only the other captain, organiser or creator can reject this proposal.');
        }

        return DB::transaction(function () use ($request, $actor) {
            $locked = LocalMatchChangeRequest::lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== LocalMatchChangeRequest::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This proposal has already been reviewed.']);
            }
            $locked->fill([
                'status' => LocalMatchChangeRequest::STATUS_REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            return $locked;
        });
    }

    private function applyReschedule(
        LocalMatch $locked,
        User $actor,
        Carbon $newAt,
        ?string $reason,
        ?string $note,
        ?Carbon $reportingAt
    ): LocalMatchStatusHistory {
        $oldStatus = $locked->status;
        $oldScheduled = $locked->scheduled_at;

        $updates = [
            'scheduled_at' => $newAt,
            'starts_at' => $newAt,
            'closure_pending_at' => null,
            'captain_reminder_sent_at' => null,
            'reschedule_count' => (int) ($locked->reschedule_count ?? 0) + 1,
            'last_status_updated_by_user_id' => $actor->id,
            'last_status_updated_at' => now(),
        ];
        if ($reportingAt !== null) {
            $updates['reporting_at'] = $reportingAt;
        }
        if (in_array($oldStatus, self::PRE_START_STATUSES, true)) {
            $updates['status'] = LocalMatch::STATUS_SCHEDULED;
        }

        $locked->fill($updates)->save();

        $history = $this->writeHistory($locked, $oldStatus, $locked->status, 'reschedule', $this->nullableText($reason), $this->nullableText($note), $actor, [
            'reschedule_count' => $locked->reschedule_count,
        ], $oldScheduled, $newAt);

        $this->notify(
            $locked,
            $this->stakeholderIds($locked),
            'local_match_rescheduled',
            'Match rescheduled',
            'The match is now scheduled for '.$newAt->format('d M Y, h:i A').'.'
        );

        return $history;
    }

    private function applyAbandon(LocalMatch $locked, User $actor, string $reason, ?string $note): LocalMatchStatusHistory
    {
        $oldStatus = $locked->status;

        $locked->fill([
            'status' => LocalMatch::STATUS_ABANDONED,
            'abandon_reason' => $reason,
            'abandoned_at' => now(),
            'share_points_snapshot' => $locked->tournament_id
                ? (bool) (LocalMatch::find($locked->id)?->tournament?->share_abandoned_no_result_points ?? true)
                : null,
            'ended_at' => now(),
            'last_status_updated_by_user_id' => $actor->id,
            'last_status_updated_at' => now(),
        ])->save();

        $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_ABANDONED, 'abandon', $reason, $note, $actor);

        $this->recalculateIfTournament($locked);
        $this->notify($locked, $this->stakeholderIds($locked), 'local_match_abandoned', 'Match abandoned', 'The match has been abandoned. Reason: '.$reason);

        return $history;
    }

    private function applyNoResult(LocalMatch $locked, User $actor, string $reason, ?string $note): LocalMatchStatusHistory
    {
        $oldStatus = $locked->status;

        $locked->fill([
            'status' => LocalMatch::STATUS_NO_RESULT,
            'no_result_reason' => $reason,
            'share_points_snapshot' => $locked->tournament_id
                ? (bool) (LocalMatch::find($locked->id)?->tournament?->share_abandoned_no_result_points ?? true)
                : null,
            'ended_at' => now(),
            'last_status_updated_by_user_id' => $actor->id,
            'last_status_updated_at' => now(),
        ])->save();

        $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_NO_RESULT, 'no_result', $reason, $note, $actor);

        $this->recalculateIfTournament($locked);
        $this->notify($locked, $this->stakeholderIds($locked), 'local_match_no_result', 'No result', 'The match has been marked no result. Reason: '.$reason);

        return $history;
    }

    private function applyWalkover(LocalMatch $locked, User $actor, int $presentTeamId, string $reason, ?string $note): LocalMatchStatusHistory
    {
        if (! $this->isWalkoverAvailable($locked)) {
            $availableAt = $this->walkoverAvailableAt($locked);
            throw ValidationException::withMessages([
                'walkover' => 'A walkover can only be recorded 30 minutes after the scheduled start time'.($availableAt ? ' (from '.$availableAt->format('d M Y, h:i A').')' : '').'.',
            ]);
        }

        $oldStatus = $locked->status;
        $teamName = match ($presentTeamId) {
            (int) $locked->team_a_id => $locked->teamA?->name ?? 'Team A',
            (int) $locked->team_b_id => $locked->teamB?->name ?? 'Team B',
            default => 'Winning team',
        };

        $locked->fill([
            'status' => LocalMatch::STATUS_WALKOVER,
            'winner_team_id' => $presentTeamId,
            'walkover_present_team_id' => $presentTeamId,
            'walkover_reason' => $reason,
            'result_text' => 'Match awarded to '.$teamName.' by walkover.',
            'ended_at' => now(),
            'last_status_updated_by_user_id' => $actor->id,
            'last_status_updated_at' => now(),
        ])->save();

        $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_WALKOVER, 'walkover', $reason, $note, $actor, [
            'present_team_id' => $presentTeamId,
            'winner_team_id' => $presentTeamId,
        ]);

        $this->recalculateIfTournament($locked);
        $this->notify($locked, $this->stakeholderIds($locked), 'local_match_walkover', 'Walkover recorded', 'Walkover awarded to '.$teamName.'. Reason: '.$reason);

        return $history;
    }

    private function applyCancel(LocalMatch $locked, User $actor, string $reason, ?string $note): LocalMatchStatusHistory
    {
        $oldStatus = $locked->status;

        $locked->fill([
            'status' => LocalMatch::STATUS_CANCELLED,
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
            'ended_at' => $locked->ended_at ?? now(),
            'last_status_updated_by_user_id' => $actor->id,
            'last_status_updated_at' => now(),
        ])->save();

        $history = $this->writeHistory($locked, $oldStatus, LocalMatch::STATUS_CANCELLED, 'cancel', $reason, $note, $actor);

        $this->recalculateIfTournament($locked);
        $this->notify($locked, $this->stakeholderIds($locked), 'local_match_cancelled', 'Match cancelled', 'The match has been cancelled. Reason: '.$reason);

        return $history;
    }

    private function writeHistory(
        LocalMatch $match,
        ?string $oldStatus,
        ?string $newStatus,
        string $action,
        ?string $reason,
        ?string $note,
        ?User $actor,
        array $metadata = [],
        ?CarbonInterface $oldScheduledAt = null,
        ?CarbonInterface $newScheduledAt = null
    ): LocalMatchStatusHistory {
        return LocalMatchStatusHistory::create([
            'local_match_id' => $match->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'action' => $action,
            'reason' => $reason,
            'note' => $note,
            'old_scheduled_at' => $oldScheduledAt ?? $match->scheduled_at,
            'new_scheduled_at' => $newScheduledAt ?? $match->scheduled_at,
            'metadata' => $metadata ?: null,
            'changed_by_user_id' => $actor?->id,
        ]);
    }

    private function assertNotTerminal(LocalMatch $match): void
    {
        if (in_array($match->status, self::TERMINAL_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'This match is already finished and cannot be changed.']);
        }
    }

    private function assertCanEnd(LocalMatch $match): void
    {
        $this->assertNotTerminal($match);
    }

    private function hasStarted(LocalMatch $match): bool
    {
        if ($match->actual_start_at !== null) {
            return true;
        }

        return in_array($match->status, [
            LocalMatch::STATUS_LIVE,
            LocalMatch::STATUS_INTERRUPTED,
            LocalMatch::STATUS_INNINGS_BREAK,
            LocalMatch::STATUS_PENDING_CONFIRMATION,
            LocalMatch::STATUS_DISPUTED,
            LocalMatch::STATUS_COMPLETED,
        ], true);
    }

    private function assertReschedulable(LocalMatch $match): void
    {
        if ($match->actual_start_at !== null || ! in_array($match->status, self::PRE_START_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'A match can only be rescheduled before it starts.']);
        }
    }

    private function authorizeDirectEnd(LocalMatch $match, User $actor, string $action): void
    {
        if ($match->isTournament()) {
            if (! $this->canOrganise($match, $actor)) {
                throw new AuthorizationException('Only the tournament organiser can mark a tournament match as '.$action.'.');
            }

            return;
        }

        if ($match->isChallenge()) {
            throw new AuthorizationException('A challenge '.$action.' must be proposed by one captain and accepted by the other captain.');
        }

        if (! $this->canOrganise($match, $actor) && ! $this->isCreator($match, $actor)) {
            throw new AuthorizationException('Only the organiser or creator can mark this match as '.$action.'.');
        }
    }

    private function canOrganise(LocalMatch $match, User $user): bool
    {
        if ($match->isTournament()) {
            return (int) $user->id === (int) ($match->organizer_id ?: $match->tournament?->organizer_id);
        }

        return (int) $user->id === (int) ($match->organizer_id ?: $match->creator_id);
    }

    private function isCreator(LocalMatch $match, User $user): bool
    {
        return (int) $user->id === (int) $match->creator_id;
    }

    private function isScorer(LocalMatch $match, User $user): bool
    {
        if ((int) $user->id === (int) $match->scorer_id) {
            return true;
        }

        return $match->scorers()->where('user_id', $user->id)->exists();
    }

    private function isCaptain(LocalMatch $match, User $user): bool
    {
        $ids = array_filter([
            (int) ($match->team_a_captain_id ?: $match->teamA?->captain_user_id),
            (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id),
        ]);

        return in_array((int) $user->id, $ids, true);
    }

    private function isOtherCaptain(LocalMatch $match, User $user, int $requesterId): bool
    {
        if ((int) $user->id === $requesterId) {
            return false;
        }

        return $this->isCaptain($match, $user);
    }

    private function normaliseDelayReason(?string $reason): ?string
    {
        if ($reason === null || trim($reason) === '') {
            return null;
        }

        $reason = strtolower(trim($reason));
        if (! in_array($reason, LocalMatch::DELAY_REASONS, true)) {
            throw ValidationException::withMessages(['delay_reason' => 'Invalid delay reason.']);
        }

        return $reason;
    }

    private function delayReasonLabel(?string $reason): ?string
    {
        return match ($reason) {
            'rain' => 'Rain',
            'wet_outfield' => 'Wet outfield',
            'team_late' => 'Team late',
            'ground_issue' => 'Ground issue',
            'light_issue' => 'Bad light',
            'scorer_late' => 'Scorer late',
            'other' => 'Other',
            default => null,
        };
    }

    private function nullableText(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    private function nullableDateTime(CarbonInterface|string|null $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof CarbonInterface
            ? Carbon::instance($value)
            : Carbon::parse($value, config('app.timezone', 'Asia/Kolkata'));
    }

    private function organiserAndCreatorIds(LocalMatch $match): array
    {
        return array_values(array_filter(array_unique([
            (int) ($match->organizer_id ?: $match->tournament?->organizer_id),
            (int) $match->creator_id,
        ])));
    }

    private function stakeholderIds(LocalMatch $match): Collection
    {
        $ids = $this->organiserAndCreatorIds($match);
        $ids[] = (int) ($match->team_a_captain_id ?: $match->teamA?->captain_user_id);
        $ids[] = (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id);
        $ids[] = (int) $match->scorer_id;

        foreach ($match->scorers()->pluck('user_id') as $scorerId) {
            $ids[] = (int) $scorerId;
        }

        return collect($ids)->filter()->unique()->values();
    }

    private function notify(LocalMatch $match, Collection|array $userIds, string $type, string $title, string $body): void
    {
        $ids = collect($userIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return;
        }

        $scorerIds = $match->scorers()->pluck('user_id')->map(fn ($id) => (int) $id)->push((int) $match->scorer_id)->filter()->unique();
        $users = User::whereIn('id', $ids)->get(['id']);

        foreach ($users as $user) {
            $url = $scorerIds->contains((int) $user->id)
                ? route('local-cricket.matches.score', ['match' => $match->id])
                : route('local-cricket.matches.show', ['id' => $match->id]);
            try {
                UserNotification::create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'title' => $title,
                    'body' => $body,
                    'action_url' => $url,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Match timing in-app notification failed', [
                    'user_id' => $user->id,
                    'type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function recalculateIfTournament(LocalMatch $match): void
    {
        if ($match->tournament_id) {
            $tournament = $match->tournament;
            if ($tournament) {
                $this->nrr->recalculateTournamentStandings($tournament);
            }
            if (\App\Services\LocalTournamentKnockoutService::isKnockout($match->stage_type)) {
                try {
                    app(\App\Services\LocalTournamentKnockoutService::class)->syncFromMatch($match);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Knockout advance failed', ['match_id' => $match->id, 'error' => $e->getMessage()]);
                }
            }
        }
    }
}
