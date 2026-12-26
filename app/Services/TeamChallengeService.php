<?php

namespace App\Services;

use App\Mail\TeamChallengeNotificationMail;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\TeamChallengeSquad;
use App\Models\User;
use App\Models\UserNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class TeamChallengeService
{
    public function calculateExpiry(Carbon $matchStart, ?Carbon $from = null): Carbon
    {
        $now = $from ?? now(config('app.timezone'));
        $fortyEightHours = $now->copy()->addHours(48);
        $twoHoursBeforeMatch = $matchStart->copy()->subHours(2);

        return $fortyEightHours->lessThan($twoHoursBeforeMatch)
            ? $fortyEightHours
            : $twoHoursBeforeMatch;
    }

    private function guardNotExpired(TeamChallenge $locked): void
    {
        $now = now(config('app.timezone'));
        if (
            $locked->status === TeamChallenge::STATUS_EXPIRED
            || ($locked->expires_at && $locked->expires_at->lessThanOrEqualTo($now))
        ) {
            if ($locked->status !== TeamChallenge::STATUS_EXPIRED) {
                $locked->update(['status' => TeamChallenge::STATUS_EXPIRED]);
            }

            throw ValidationException::withMessages([
                'status' => 'This challenge has expired and cannot be acted upon.',
            ]);
        }
    }

    private function guardMatchInFuture(Carbon $matchStart, string $field = 'match_date'): void
    {
        if ($matchStart->lessThanOrEqualTo(now(config('app.timezone')))) {
            throw ValidationException::withMessages([
                $field => 'Match date and start time must be in the future.',
            ]);
        }
    }

    public function calculateProposalExpiry(Carbon $matchStart, ?Carbon $from = null): Carbon
    {
        $now = $from ?? now(config('app.timezone'));
        $fortyEightHours = $now->copy()->addHours(48);
        $twelveHoursBeforeMatch = $matchStart->copy()->subHours(12);

        return $fortyEightHours->lessThan($twelveHoursBeforeMatch)
            ? $fortyEightHours
            : $twelveHoursBeforeMatch;
    }

    private function isTeamCaptain(?LocalTeam $team, User $user): bool
    {
        if (! $team) {
            return false;
        }

        $captainId = (int) ($team->captain_user_id ?: $team->created_by_user_id ?: $team->created_by);

        return $captainId > 0 && (int) $user->id === $captainId;
    }

    public function createChallenge(
        User $user,
        LocalTeam $challengerTeam,
        array $data,
        array $tentativePlayingIds = [],
        array $tentativeExtraIds = []
    ): TeamChallenge {
        if (!TeamChallenge::isMember($challengerTeam, $user)) {
            throw ValidationException::withMessages([
                'challenger_team_id' => 'You are not a member of the selected challenger team.',
            ]);
        }

        $mode = $data['mode'] ?? TeamChallenge::MODE_DIRECT;
        $opponentTeam = null;

        if ($mode === TeamChallenge::MODE_DIRECT) {
            $opponentTeam = LocalTeam::findOrFail($data['opponent_team_id']);
            if ((int) $opponentTeam->id === (int) $challengerTeam->id) {
                throw ValidationException::withMessages([
                    'opponent_team_id' => 'You cannot challenge your own team.',
                ]);
            }
            if (TeamChallenge::isMember($opponentTeam, $user)) {
                throw ValidationException::withMessages([
                    'opponent_team_id' => 'You cannot challenge a team where you are already a member.',
                ]);
            }

            $duplicate = TeamChallenge::query()
                ->where('challenger_team_id', $challengerTeam->id)
                ->where('opponent_team_id', $opponentTeam->id)
                ->whereDate('match_date', $data['match_date'])
                ->whereIn('status', TeamChallenge::ACTIVE_STATUSES)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'opponent_team_id' => 'An active challenge to this team for the same date already exists.',
                ]);
            }

            $activeDirectCount = TeamChallenge::query()
                ->where('challenger_team_id', $challengerTeam->id)
                ->where('mode', TeamChallenge::MODE_DIRECT)
                ->whereIn('status', TeamChallenge::ACTIVE_STATUSES)
                ->count();

            if ($activeDirectCount >= TeamChallenge::MAX_ACTIVE_DIRECT_PER_TEAM) {
                throw ValidationException::withMessages([
                    'challenger_team_id' => 'Your team has reached the maximum limit of active direct challenges.',
                ]);
            }
        } else {
            $activeOpenCount = TeamChallenge::query()
                ->where('challenger_team_id', $challengerTeam->id)
                ->where('mode', TeamChallenge::MODE_OPEN)
                ->whereIn('status', TeamChallenge::ACTIVE_STATUSES)
                ->count();

            if ($activeOpenCount >= TeamChallenge::MAX_ACTIVE_OPEN_PER_TEAM) {
                throw ValidationException::withMessages([
                    'challenger_team_id' => 'Your team has reached the maximum limit of active open challenges.',
                ]);
            }
        }

        $matchStart = Carbon::parse("{$data['match_date']} {$data['start_time']}", config('app.timezone'));
        $this->guardMatchInFuture($matchStart);

        $isLeadership = TeamChallenge::isLeadership($challengerTeam, $user);
        $status = $isLeadership
            ? ($mode === TeamChallenge::MODE_DIRECT ? TeamChallenge::STATUS_PENDING : TeamChallenge::STATUS_OPEN)
            : TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL;

        $expiresAt = $status === TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL
            ? $this->calculateProposalExpiry($matchStart)
            : $this->calculateExpiry($matchStart);

        $challenge = DB::transaction(function () use (
            $user,
            $challengerTeam,
            $opponentTeam,
            $mode,
            $status,
            $data,
            $expiresAt,
            $tentativePlayingIds,
            $tentativeExtraIds
        ) {
            $challenge = TeamChallenge::create([
                'challenger_team_id' => $challengerTeam->id,
                'opponent_team_id' => $opponentTeam?->id,
                'created_by_user_id' => $user->id,
                'mode' => $mode,
                'status' => $status,
                'target_state' => $data['target_state'] ?? null,
                'target_district' => $data['target_district'] ?? null,
                'match_date' => $data['match_date'],
                'start_time' => $data['start_time'],
                'match_type' => $data['match_type'],
                'overs' => $data['overs'] ?? null,
                'players_per_side' => $data['players_per_side'],
                'ball_type' => $data['ball_type'],
                'pitch_type' => $data['pitch_type'] ?? null,
                'ground_choice' => $data['ground_choice'],
                'ground_name' => $data['ground_name'] ?? null,
                'ground_address' => $data['ground_address'] ?? null,
                'rules' => $data['rules'] ?? [],
                'rules_note' => $data['rules_note'] ?? null,
                'challenger_contact_name' => $data['challenger_contact_name'],
                'challenger_contact_number' => $data['challenger_contact_number'],
                'expires_at' => $expiresAt,
            ]);

            $this->saveSquadSelection(
                $challenge,
                $challengerTeam,
                $user,
                TeamChallengeSquad::TYPE_TENTATIVE,
                $tentativePlayingIds,
                $tentativeExtraIds,
                false
            );

            return $challenge;
        });

        if ($status === TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL) {
            $this->notifyUsers(
                $this->captainAndCreatorUsers($challengerTeam),
                'challenge_captain_approval',
                'Challenge Needs Captain Approval',
                "{$user->name} created a challenge for {$challengerTeam->name} that needs your approval.",
                route('local-cricket.challenges.show', $challenge->id),
                $challenge,
                false
            );
        } elseif ($mode === TeamChallenge::MODE_DIRECT && $opponentTeam) {
            $this->notifyUsers(
                $this->leadershipUsers($opponentTeam),
                'challenge_received',
                "New Match Challenge from {$challengerTeam->name}",
                "{$challengerTeam->name} has challenged {$opponentTeam->name} for {$challenge->match_date->format('d M Y')}.",
                route('local-cricket.challenges.show', $challenge->id),
                $challenge,
                true
            );
        }

        return $challenge;
    }

    public function approveCaptainChallenge(TeamChallenge $challenge, User $captain): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $captain) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->status !== TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL) {
                throw ValidationException::withMessages(['status' => 'Challenge is no longer pending captain approval.']);
            }

            if (!TeamChallenge::isCaptainOrCreator($locked->challengerTeam, $captain)) {
                throw ValidationException::withMessages(['auth' => 'Only captain or creator can approve this challenge.']);
            }

            $this->guardMatchInFuture($locked->matchDateTime(), 'status');

            if ($locked->mode === TeamChallenge::MODE_DIRECT) {
                if (! $locked->opponentTeam || (int) $locked->opponent_team_id === (int) $locked->challenger_team_id) {
                    throw ValidationException::withMessages(['opponent_team_id' => 'You cannot challenge your own team.']);
                }

                $duplicate = TeamChallenge::query()
                    ->where('id', '!=', $locked->id)
                    ->where('challenger_team_id', $locked->challenger_team_id)
                    ->where('opponent_team_id', $locked->opponent_team_id)
                    ->whereDate('match_date', $locked->match_date)
                    ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED])
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages(['opponent_team_id' => 'An active challenge to this team for the same date already exists.']);
                }

                $activeDirectCount = TeamChallenge::query()
                    ->where('id', '!=', $locked->id)
                    ->where('challenger_team_id', $locked->challenger_team_id)
                    ->where('mode', TeamChallenge::MODE_DIRECT)
                    ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED])
                    ->count();

                if ($activeDirectCount >= TeamChallenge::MAX_ACTIVE_DIRECT_PER_TEAM) {
                    throw ValidationException::withMessages(['challenger_team_id' => 'Your team has reached the maximum limit of active direct challenges.']);
                }
            } else {
                $activeOpenCount = TeamChallenge::query()
                    ->where('id', '!=', $locked->id)
                    ->where('challenger_team_id', $locked->challenger_team_id)
                    ->where('mode', TeamChallenge::MODE_OPEN)
                    ->where('status', TeamChallenge::STATUS_OPEN)
                    ->count();

                if ($activeOpenCount >= TeamChallenge::MAX_ACTIVE_OPEN_PER_TEAM) {
                    throw ValidationException::withMessages(['challenger_team_id' => 'Your team has reached the maximum limit of active open challenges.']);
                }
            }

            $newStatus = $locked->mode === TeamChallenge::MODE_DIRECT
                ? TeamChallenge::STATUS_PENDING
                : TeamChallenge::STATUS_OPEN;

            $locked->update([
                'status' => $newStatus,
                'approved_by_user_id' => $captain->id,
                'approved_at' => now(),
                'expires_at' => $this->calculateExpiry($locked->matchDateTime()),
            ]);

            if ($locked->mode === TeamChallenge::MODE_DIRECT && $locked->opponentTeam) {
                $this->notifyUsers(
                    $this->leadershipUsers($locked->opponentTeam),
                    'challenge_received',
                    "New Match Challenge from {$locked->challengerTeam->name}",
                    "{$locked->challengerTeam->name} has challenged {$locked->opponentTeam->name}.",
                    route('local-cricket.challenges.show', $locked->id),
                    $locked,
                    true
                );
            }

            return $locked->fresh();
        });
    }

    public function rejectCaptainChallenge(TeamChallenge $challenge, User $captain): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $captain) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->status !== TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL) {
                throw ValidationException::withMessages(['status' => 'Challenge is no longer pending captain approval.']);
            }

            if (!TeamChallenge::isCaptainOrCreator($locked->challengerTeam, $captain)) {
                throw ValidationException::withMessages(['auth' => 'Only captain or creator can reject this challenge.']);
            }

            $locked->update([
                'status' => TeamChallenge::STATUS_REJECTED_BY_CAPTAIN,
            ]);

            if ($locked->createdBy) {
                $this->notifyUsers(
                    collect([$locked->createdBy]),
                    'challenge_captain_rejected',
                    'Challenge Request Rejected',
                    "Your challenge request for {$locked->challengerTeam->name} was rejected by the captain.",
                    route('local-cricket.challenges.show', $locked->id),
                    $locked,
                    false
                );
            }

            return $locked->fresh();
        });
    }

    public function acceptDirectChallenge(
        TeamChallenge $challenge,
        User $user,
        string $contactName,
        string $contactNumber
    ): TeamChallenge {
        return DB::transaction(function () use ($challenge, $user, $contactName, $contactNumber) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->mode !== TeamChallenge::MODE_DIRECT || $locked->status !== TeamChallenge::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This challenge cannot be accepted in its current state.']);
            }

            $this->guardNotExpired($locked);
            $this->guardMatchInFuture($locked->matchDateTime(), 'status');

            if (!$locked->opponentTeam || ! $this->isTeamCaptain($locked->opponentTeam, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only opponent team captain can accept this challenge.']);
            }

            $locked->update([
                'status' => TeamChallenge::STATUS_ACCEPTED,
                'opponent_contact_name' => $contactName,
                'opponent_contact_number' => $contactNumber,
                'contact_revealed_at' => $locked->contact_revealed_at ?? now(),
                'accepted_by_user_id' => $user->id,
                'accepted_at' => now(),
            ]);

            $this->notifyAcceptance($locked);

            return $locked->fresh();
        });
    }

    public function declineDirectChallenge(TeamChallenge $challenge, User $user): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $user) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->mode !== TeamChallenge::MODE_DIRECT || !in_array($locked->status, [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED], true)) {
                throw ValidationException::withMessages(['status' => 'This challenge cannot be declined.']);
            }

            if (!$locked->opponentTeam || ! $this->isTeamCaptain($locked->opponentTeam, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only opponent team captain can decline this challenge.']);
            }

            $locked->update(['status' => TeamChallenge::STATUS_DECLINED]);

            $recipients = $this->leadershipUsers($locked->challengerTeam);
            if ($locked->createdBy) {
                $recipients = $recipients->push($locked->createdBy)->unique('id');
            }

            $this->notifyUsers(
                $recipients,
                'challenge_declined',
                'Challenge Declined',
                "{$locked->opponentTeam->name} declined the match challenge.",
                route('local-cricket.challenges.show', $locked->id),
                $locked,
                false
            );

            return $locked->fresh();
        });
    }

    public function sendCounter(
        TeamChallenge $challenge,
        LocalTeam $respondingTeam,
        User $user,
        array $terms,
        string $contactName,
        string $contactNumber,
        ?string $message = null
    ): TeamChallengeResponse {
        return DB::transaction(function () use ($challenge, $respondingTeam, $user, $terms, $contactName, $contactNumber, $message) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->mode !== TeamChallenge::MODE_DIRECT || !in_array($locked->status, [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED], true)) {
                throw ValidationException::withMessages(['status' => 'Counter proposal is not allowed in the current state.']);
            }

            $this->guardNotExpired($locked);

            if (
                ! in_array((int) $respondingTeam->id, [(int) $locked->challenger_team_id, (int) $locked->opponent_team_id], true)
                || ! $this->isTeamCaptain($respondingTeam, $user)
            ) {
                throw ValidationException::withMessages(['auth' => 'Only the two captains involved can send a counter proposal.']);
            }

            $counterCount = $locked->responses()
                ->where('response_type', TeamChallengeResponse::TYPE_COUNTER)
                ->count();

            if ($counterCount >= 2) {
                throw ValidationException::withMessages(['counter' => 'Maximum 2 counter proposals are allowed for this challenge.']);
            }

            // Supersede previous pending counters
            $locked->responses()
                ->where('response_type', TeamChallengeResponse::TYPE_COUNTER)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->update(['status' => TeamChallengeResponse::STATUS_SUPERSEDED]);

            $response = TeamChallengeResponse::create([
                'team_challenge_id' => $locked->id,
                'responding_team_id' => $respondingTeam->id,
                'responded_by_user_id' => $user->id,
                'response_type' => TeamChallengeResponse::TYPE_COUNTER,
                'proposed_terms' => $terms,
                'message' => $message,
                'contact_name' => $contactName,
                'contact_number' => $contactNumber,
                'status' => TeamChallengeResponse::STATUS_PENDING,
            ]);

            $updates = [
                'status' => TeamChallenge::STATUS_COUNTERED,
                'contact_revealed_at' => $locked->contact_revealed_at ?? now(),
            ];

            if ((int) $respondingTeam->id === (int) $locked->opponent_team_id) {
                $updates['opponent_contact_name'] = $contactName;
                $updates['opponent_contact_number'] = $contactNumber;
                $notifyTeam = $locked->challengerTeam;
            } else {
                $updates['challenger_contact_name'] = $contactName;
                $updates['challenger_contact_number'] = $contactNumber;
                $notifyTeam = $locked->opponentTeam;
            }

            $locked->update($updates);

            if ($notifyTeam) {
                $this->notifyUsers(
                    $this->leadershipUsers($notifyTeam),
                    'challenge_countered',
                    "Counter Proposal from {$respondingTeam->name}",
                    "{$respondingTeam->name} sent a counter proposal. Contact numbers are now shared with leadership.",
                    route('local-cricket.challenges.show', $locked->id),
                    $locked,
                    true
                );
            }

            return $response;
        });
    }

    public function acceptCounter(TeamChallenge $challenge, TeamChallengeResponse $counter, User $user): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $counter, $user) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);
            $lockedCounter = TeamChallengeResponse::lockForUpdate()->findOrFail($counter->id);

            if ($locked->status !== TeamChallenge::STATUS_COUNTERED || $lockedCounter->status !== TeamChallengeResponse::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This counter proposal is no longer active.']);
            }

            $this->guardNotExpired($locked);

            $otherTeam = (int) $lockedCounter->responding_team_id === (int) $locked->opponent_team_id
                ? $locked->challengerTeam
                : $locked->opponentTeam;

            if (! $this->isTeamCaptain($otherTeam, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only the receiving team captain can accept this counter.']);
            }

            $terms = $lockedCounter->proposed_terms ?? [];
            $lockedCounter->update(['status' => TeamChallengeResponse::STATUS_ACCEPTED]);

            $locked->update([
                'match_date' => $terms['match_date'] ?? $locked->match_date,
                'start_time' => $terms['start_time'] ?? $locked->start_time,
                'match_type' => $terms['match_type'] ?? $locked->match_type,
                'overs' => array_key_exists('overs', $terms) ? $terms['overs'] : $locked->overs,
                'players_per_side' => $terms['players_per_side'] ?? $locked->players_per_side,
                'ball_type' => $terms['ball_type'] ?? $locked->ball_type,
                'ground_choice' => $terms['ground_choice'] ?? $locked->ground_choice,
                'ground_name' => $terms['ground_name'] ?? $locked->ground_name,
                'ground_address' => $terms['ground_address'] ?? $locked->ground_address,
                'rules' => $terms['rules'] ?? $locked->rules,
                'status' => TeamChallenge::STATUS_ACCEPTED,
                'accepted_by_user_id' => $user->id,
                'accepted_at' => now(),
                'contact_revealed_at' => $locked->contact_revealed_at ?? now(),
            ]);

            $this->notifyAcceptance($locked);

            return $locked->fresh();
        });
    }

    public function submitOpenInterest(
        TeamChallenge $challenge,
        LocalTeam $respondingTeam,
        User $user,
        array $terms,
        string $contactName,
        string $contactNumber,
        ?string $message = null
    ): TeamChallengeResponse {
        return DB::transaction(function () use ($challenge, $respondingTeam, $user, $terms, $contactName, $contactNumber, $message) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);

            if ($locked->mode !== TeamChallenge::MODE_OPEN || $locked->status !== TeamChallenge::STATUS_OPEN) {
                throw ValidationException::withMessages(['status' => 'This open challenge is no longer accepting interests.']);
            }

            if ((int) $respondingTeam->id === (int) $locked->challenger_team_id || TeamChallenge::isMember($locked->challengerTeam, $user)) {
                throw ValidationException::withMessages(['team' => 'You cannot submit interest for your own team.']);
            }

            if (!TeamChallenge::isLeadership($respondingTeam, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only team creator, captain, or vice-captain can submit interest.']);
            }

            $existing = $locked->responses()
                ->where('responding_team_id', $respondingTeam->id)
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages(['team' => 'Your team has already submitted interest for this challenge.']);
            }

            $response = TeamChallengeResponse::create([
                'team_challenge_id' => $locked->id,
                'responding_team_id' => $respondingTeam->id,
                'responded_by_user_id' => $user->id,
                'response_type' => TeamChallengeResponse::TYPE_INTEREST,
                'proposed_terms' => $terms,
                'message' => $message,
                'contact_name' => $contactName,
                'contact_number' => $contactNumber,
                'status' => TeamChallengeResponse::STATUS_PENDING,
            ]);

            if (!$locked->contact_revealed_at) {
                $locked->update(['contact_revealed_at' => now()]);
            }

            $this->notifyUsers(
                $this->leadershipUsers($locked->challengerTeam),
                'open_challenge_interest',
                "New Interest from {$respondingTeam->name}",
                "{$respondingTeam->name} is interested in your open challenge.",
                route('local-cricket.challenges.show', $locked->id),
                $locked,
                true
            );

            return $response;
        });
    }

    public function selectOpenInterest(TeamChallenge $challenge, TeamChallengeResponse $interest, User $user): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $interest, $user) {
            $locked = TeamChallenge::lockForUpdate()->findOrFail($challenge->id);
            $lockedInterest = TeamChallengeResponse::lockForUpdate()->findOrFail($interest->id);

            if ($locked->mode !== TeamChallenge::MODE_OPEN || $locked->status !== TeamChallenge::STATUS_OPEN) {
                throw ValidationException::withMessages(['status' => 'This open challenge has already been filled or closed.']);
            }

            if (!TeamChallenge::isLeadership($locked->challengerTeam, $user)) {
                throw ValidationException::withMessages(['auth' => 'Only challenger team leadership can select an opponent.']);
            }

            if ($lockedInterest->status !== TeamChallengeResponse::STATUS_PENDING) {
                throw ValidationException::withMessages(['status' => 'This interest is no longer pending.']);
            }

            $lockedInterest->update(['status' => TeamChallengeResponse::STATUS_SELECTED]);

            $locked->responses()
                ->where('id', '!=', $lockedInterest->id)
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->update(['status' => TeamChallengeResponse::STATUS_FILLED]);

            $terms = $lockedInterest->proposed_terms ?? [];

            $locked->update([
                'opponent_team_id' => $lockedInterest->responding_team_id,
                'opponent_contact_name' => $lockedInterest->contact_name,
                'opponent_contact_number' => $lockedInterest->contact_number,
                'match_date' => $terms['match_date'] ?? $locked->match_date,
                'start_time' => $terms['start_time'] ?? $locked->start_time,
                'overs' => array_key_exists('overs', $terms) ? $terms['overs'] : $locked->overs,
                'players_per_side' => $terms['players_per_side'] ?? $locked->players_per_side,
                'ball_type' => $terms['ball_type'] ?? $locked->ball_type,
                'ground_choice' => $terms['ground_choice'] ?? $locked->ground_choice,
                'ground_name' => $terms['ground_name'] ?? $locked->ground_name,
                'ground_address' => $terms['ground_address'] ?? $locked->ground_address,
                'status' => TeamChallenge::STATUS_ACCEPTED,
                'accepted_by_user_id' => $user->id,
                'accepted_at' => now(),
                'contact_revealed_at' => $locked->contact_revealed_at ?? now(),
            ]);

            $this->notifyAcceptance($locked);

            return $locked->fresh();
        });
    }

    public function declineOpenInterest(TeamChallenge $challenge, TeamChallengeResponse $interest, User $user): void
    {
        if (!TeamChallenge::isLeadership($challenge->challengerTeam, $user)) {
            throw ValidationException::withMessages(['auth' => 'Unauthorized.']);
        }

        if ($interest->status === TeamChallengeResponse::STATUS_PENDING) {
            $interest->update(['status' => TeamChallengeResponse::STATUS_REJECTED]);
        }
    }

    public function withdrawOpenInterest(TeamChallenge $challenge, TeamChallengeResponse $interest, User $user): void
    {
        if (!TeamChallenge::isLeadership($interest->respondingTeam, $user)) {
            throw ValidationException::withMessages(['auth' => 'Unauthorized.']);
        }

        if ($interest->status === TeamChallengeResponse::STATUS_PENDING) {
            $interest->update(['status' => TeamChallengeResponse::STATUS_WITHDRAWN]);
        }
    }

    public function cancelChallenge(TeamChallenge $challenge, User $user, ?string $reason = null): TeamChallenge
    {
        return DB::transaction(function () use ($challenge, $user, $reason) {
            $locked = TeamChallenge::with(['challengerTeam', 'opponentTeam'])->lockForUpdate()->findOrFail($challenge->id);

            if (in_array($locked->status, [
                TeamChallenge::STATUS_CANCELLED,
                TeamChallenge::STATUS_DECLINED,
                TeamChallenge::STATUS_REJECTED_BY_CAPTAIN,
                TeamChallenge::STATUS_EXPIRED,
            ], true)) {
                throw ValidationException::withMessages(['status' => 'This challenge is already closed.']);
            }

            $isCapA = $this->isTeamCaptain($locked->challengerTeam, $user);
            $isCapB = $locked->opponentTeam && $this->isTeamCaptain($locked->opponentTeam, $user);
            if (! $isCapA && ! $isCapB) {
                throw ValidationException::withMessages(['auth' => 'Only the two captains involved can cancel this challenge.']);
            }

            $linkedMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
                ->where('source_id', $locked->id)
                ->first();

            if ($linkedMatch && (
                $linkedMatch->toss_status === LocalMatch::TOSS_COMPLETED
                || in_array($linkedMatch->status, [
                    LocalMatch::STATUS_LIVE,
                    LocalMatch::STATUS_INNINGS_BREAK,
                    LocalMatch::STATUS_PENDING_CONFIRMATION,
                    LocalMatch::STATUS_DISPUTED,
                    LocalMatch::STATUS_COMPLETED,
                ], true)
            )) {
                throw ValidationException::withMessages(['status' => 'Cannot cancel after toss or match start.']);
            }

            $wasAccepted = $locked->status === TeamChallenge::STATUS_ACCEPTED;
            if ($wasAccepted && empty(trim((string) $reason))) {
                throw ValidationException::withMessages(['reason' => 'A cancellation reason is required after acceptance.']);
            }

            $now = now(config('app.timezone'));
            $matchTime = $linkedMatch?->starts_at ?? $locked->matchDateTime();
            $isLate = $matchTime ? $now->greaterThanOrEqualTo($matchTime->copy()->subHours(24)) : false;

            $locked->update([
                'status' => TeamChallenge::STATUS_CANCELLED,
                'cancelled_by_user_id' => $user->id,
                'cancellation_reason' => trim((string) $reason) ?: null,
                'cancelled_at' => now(),
                'is_late_cancellation' => $isLate,
            ]);

            if ($linkedMatch && $linkedMatch->status !== LocalMatch::STATUS_CANCELLED) {
                $linkedMatch->update([
                    'status' => LocalMatch::STATUS_CANCELLED,
                    'cancellation_reason' => trim((string) $reason) ?: null,
                    'cancelled_by_user_id' => $user->id,
                    'cancelled_at' => now(),
                    'is_late_cancellation' => $isLate,
                ]);
            }

            if ($wasAccepted) {
                $recipients = $this->leadershipAndSquadUsers($locked->challengerTeam)
                    ->merge($this->leadershipAndSquadUsers($locked->opponentTeam))
                    ->unique('id');

                $this->notifyUsers(
                    $recipients,
                    'challenge_cancelled',
                    'Accepted Match Cancelled',
                    "The match between {$locked->challengerTeam->name} and {$locked->opponentTeam?->name} was cancelled. Reason: {$reason}",
                    route('local-cricket.challenges.show', $locked->id),
                    $locked,
                    false
                );
            }

            return $locked->fresh();
        });
    }

    public function lockFinalSquad(
        TeamChallenge $challenge,
        LocalTeam $team,
        User $user,
        array $playingMemberIds,
        array $extraMemberIds = []
    ): void {
        if ($challenge->status !== TeamChallenge::STATUS_ACCEPTED) {
            throw ValidationException::withMessages(['status' => 'Final squad can only be locked after acceptance.']);
        }

        if (! $this->isTeamCaptainOrViceCaptain($team, $user)) {
            throw ValidationException::withMessages(['auth' => 'Only team captain or vice-captain can lock the playing squad.']);
        }

        $linkedMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->first();

        if ($linkedMatch && $linkedMatch->toss_status === LocalMatch::TOSS_COMPLETED) {
            throw ValidationException::withMessages(['squad' => 'Locked playing squad cannot be changed after toss is completed.']);
        }

        if (!$challenge->canEditFinalSquad()) {
            throw ValidationException::withMessages(['squad' => 'Final squad editing window has closed.']);
        }

        $validMemberIds = $team->members()->where('status', 'active')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $playingMemberIds = array_values(array_intersect(array_unique(array_map('intval', $playingMemberIds)), $validMemberIds));
        $extraMemberIds = array_values(array_diff(array_intersect(array_unique(array_map('intval', $extraMemberIds)), $validMemberIds), $playingMemberIds));

        $requiredCount = (int) $challenge->players_per_side;
        if (count($playingMemberIds) !== $requiredCount) {
            throw ValidationException::withMessages([
                'squad' => "Select Playing {$requiredCount}: you must lock exactly {$requiredCount} players (selected " . count($playingMemberIds) . ").",
            ]);
        }

        if (count($extraMemberIds) > 2) {
            throw ValidationException::withMessages([
                'squad' => 'You can select up to 2 extra/substitute players.',
            ]);
        }

        DB::transaction(function () use ($challenge, $team, $user, $playingMemberIds, $extraMemberIds) {
            $this->saveSquadSelection(
                $challenge,
                $team,
                $user,
                TeamChallengeSquad::TYPE_FINAL,
                $playingMemberIds,
                $extraMemberIds,
                true
            );

            $column = (int) $team->id === (int) $challenge->challenger_team_id
                ? 'challenger_squad_locked_at'
                : 'opponent_squad_locked_at';

            $challenge->update([$column => now()]);
        });
    }

    public function unlockFinalSquad(TeamChallenge $challenge, LocalTeam $team, User $user): void
    {
        if (! $this->isTeamCaptainOrViceCaptain($team, $user)) {
            throw ValidationException::withMessages(['auth' => 'Only team captain or vice-captain can unlock the playing squad.']);
        }

        $linkedMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $challenge->id)
            ->first();

        if ($linkedMatch && $linkedMatch->toss_status === LocalMatch::TOSS_COMPLETED) {
            throw ValidationException::withMessages(['squad' => 'Locked playing squad cannot be changed after toss is completed.']);
        }

        if (!$challenge->canEditFinalSquad()) {
            throw ValidationException::withMessages(['squad' => 'Final squad editing window has closed.']);
        }

        $column = (int) $team->id === (int) $challenge->challenger_team_id
            ? 'challenger_squad_locked_at'
            : 'opponent_squad_locked_at';

        $challenge->update([$column => null]);
    }

    private function isTeamCaptainOrViceCaptain(LocalTeam $team, User $user): bool
    {
        return (int) $team->captain_user_id === (int) $user->id
            || ($team->vice_captain_user_id && (int) $team->vice_captain_user_id === (int) $user->id);
    }

    public function expireChallenges(): int
    {
        $now = now(config('app.timezone'));
        $expired = TeamChallenge::query()
            ->whereIn('status', TeamChallenge::ACTIVE_STATUSES)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->get();

        $count = 0;
        foreach ($expired as $challenge) {
            $challenge->update(['status' => TeamChallenge::STATUS_EXPIRED]);
            $count++;

            $recipients = $this->leadershipUsers($challenge->challengerTeam);
            if ($challenge->createdBy) {
                $recipients = $recipients->push($challenge->createdBy)->unique('id');
            }

            $this->notifyUsers(
                $recipients,
                'challenge_expired',
                'Challenge Expired',
                "Your challenge for {$challenge->match_date->format('d M Y')} has expired.",
                route('local-cricket.challenges.show', $challenge->id),
                $challenge,
                false
            );
        }

        return $count;
    }

    public function sendPendingReminders(): int
    {
        $now = now(config('app.timezone'));
        $candidates = TeamChallenge::query()
            ->where('mode', TeamChallenge::MODE_DIRECT)
            ->where('status', TeamChallenge::STATUS_PENDING)
            ->whereNull('reminder_sent_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', $now)
            ->where('expires_at', '<=', $now->copy()->addHours(12))
            ->get();

        $count = 0;
        foreach ($candidates as $challenge) {
            if ($challenge->opponentTeam) {
                $this->notifyUsers(
                    $this->leadershipUsers($challenge->opponentTeam),
                    'challenge_reminder',
                    'Reminder: Pending Match Challenge',
                    "{$challenge->challengerTeam->name}'s challenge expires soon. Please respond.",
                    route('local-cricket.challenges.show', $challenge->id),
                    $challenge,
                    true
                );
                $challenge->update(['reminder_sent_at' => now()]);
                $count++;
            }
        }

        return $count;
    }

    private function saveSquadSelection(
        TeamChallenge $challenge,
        LocalTeam $team,
        User $user,
        string $type,
        array $playingIds,
        array $extraIds,
        bool $lock
    ): void {
        TeamChallengeSquad::query()
            ->where('team_challenge_id', $challenge->id)
            ->where('local_team_id', $team->id)
            ->where('selection_type', $type)
            ->delete();

        $validMemberIds = $team->members()->pluck('id')->all();
        $now = $lock ? now() : null;

        foreach (array_intersect($playingIds, $validMemberIds) as $memberId) {
            TeamChallengeSquad::create([
                'team_challenge_id' => $challenge->id,
                'local_team_id' => $team->id,
                'local_team_member_id' => $memberId,
                'selection_type' => $type,
                'is_extra' => false,
                'selected_by_user_id' => $user->id,
                'locked_at' => $now,
            ]);
        }

        foreach (array_intersect($extraIds, $validMemberIds) as $memberId) {
            TeamChallengeSquad::create([
                'team_challenge_id' => $challenge->id,
                'local_team_id' => $team->id,
                'local_team_member_id' => $memberId,
                'selection_type' => $type,
                'is_extra' => true,
                'selected_by_user_id' => $user->id,
                'locked_at' => $now,
            ]);
        }
    }

    private function notifyAcceptance(TeamChallenge $challenge): void
    {
        $localMatch = app(LocalMatchService::class)->createFromChallenge($challenge);

        if ($localMatch->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING) {
            $matchService = app(LocalMatchService::class);
            if ($localMatch->creator) {
                $matchService->notifyUsers(
                    collect([$localMatch->creator]),
                    'local_match_venue_pending',
                    'Complete your match venue and time',
                    "{$challenge->challengerTeam->name} vs {$challenge->opponentTeam?->name} is accepted. Please complete the venue and match time.",
                    $localMatch->canonicalUrl(),
                    ['local_match_id' => $localMatch->id]
                );
            }
            if ($localMatch->teamBCaptain && $localMatch->teamBCaptain->id !== $localMatch->creator_id) {
                $matchService->notifyUsers(
                    collect([$localMatch->teamBCaptain]),
                    'local_match_venue_awaited',
                    'Match accepted, waiting for venue details',
                    "{$challenge->challengerTeam->name} vs {$challenge->opponentTeam?->name} is accepted. Venue details are awaited from the match creator.",
                    $localMatch->canonicalUrl(),
                    ['local_match_id' => $localMatch->id]
                );
            }
        }

        $leadership = $this->leadershipUsers($challenge->challengerTeam)
            ->merge($this->leadershipUsers($challenge->opponentTeam))
            ->unique('id');

        $this->notifyUsers(
            $leadership,
            'challenge_accepted',
            'Match Challenge Accepted!',
            "{$challenge->challengerTeam->name} vs {$challenge->opponentTeam?->name} is confirmed for {$challenge->match_date->format('d M Y')}.",
            route('local-cricket.challenges.show', $challenge->id),
            $challenge,
            true
        );

        // In-app notification for non-leadership squad members (no contact numbers)
        $squadOnly = $this->leadershipAndSquadUsers($challenge->challengerTeam)
            ->merge($this->leadershipAndSquadUsers($challenge->opponentTeam))
            ->unique('id')
            ->reject(fn (User $u) => $leadership->contains('id', $u->id));

        $this->notifyUsers(
            $squadOnly,
            'challenge_accepted',
            'Upcoming Match Confirmed!',
            "{$challenge->challengerTeam->name} vs {$challenge->opponentTeam?->name} is confirmed for {$challenge->match_date->format('d M Y')}.",
            route('local-cricket.challenges.show', $challenge->id),
            $challenge,
            false
        );
    }

    private function leadershipUsers(?LocalTeam $team)
    {
        if (!$team) {
            return collect();
        }

        $ids = array_filter([
            $team->created_by_user_id,
            $team->created_by,
            $team->captain_user_id,
            $team->vice_captain_user_id,
        ]);

        return empty($ids) ? collect() : User::whereIn('id', array_unique($ids))->get();
    }

    private function captainAndCreatorUsers(?LocalTeam $team)
    {
        if (!$team) {
            return collect();
        }

        $ids = array_filter([
            $team->created_by_user_id,
            $team->created_by,
            $team->captain_user_id,
        ]);

        return empty($ids) ? collect() : User::whereIn('id', array_unique($ids))->get();
    }

    private function leadershipAndSquadUsers(?LocalTeam $team)
    {
        if (!$team) {
            return collect();
        }

        $memberUserIds = $team->members()->whereNotNull('user_id')->pluck('user_id')->all();
        $leaderIds = array_filter([
            $team->created_by_user_id,
            $team->created_by,
            $team->captain_user_id,
            $team->vice_captain_user_id,
        ]);

        $ids = array_unique(array_merge($memberUserIds, $leaderIds));
        return empty($ids) ? collect() : User::whereIn('id', $ids)->get();
    }

    private function notifyUsers(
        $users,
        string $type,
        string $title,
        string $body,
        string $actionUrl,
        TeamChallenge $challenge,
        bool $sendEmail
    ): void {
        foreach ($users as $user) {
            UserNotification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'action_url' => $actionUrl,
            ]);

            if ($sendEmail && !empty($user->email)) {
                Mail::to($user->email)->queue(new TeamChallengeNotificationMail(
                    $challenge,
                    $title,
                    $body,
                    $actionUrl
                ));
            }
        }
    }
}
