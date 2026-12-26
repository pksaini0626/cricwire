<?php

namespace App\Services;

use App\Mail\TournamentJoinRequestMail;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LocalTournamentJoinService
{
    public const MAX_REQUEST_ATTEMPTS = 3;

    public const REJECTION_REASONS = [
        'Slots full',
        'Entry fee not confirmed',
        'Squad incomplete',
        'Team not suitable',
        'Other',
    ];

    public function canSubmitForTeam(User $user, LocalTeam $team): bool
    {
        $userId = (int) $user->id;
        $isTeamCreator = (int) ($team->created_by_user_id ?? 0) === $userId
            || (int) ($team->created_by ?? 0) === $userId;
        $isTeamCaptain = (int) ($team->captain_user_id ?? 0) === $userId;
        $isAdmin = method_exists($user, 'hasRole') && $user->hasRole('admin');

        return $isTeamCreator || $isTeamCaptain || $isAdmin;
    }

    public function submitRequest(
        LocalTournament $tournament,
        LocalTeam $team,
        User $user,
        string $captainContactNumber,
        array $selectedPlayerIds,
        ?string $inviteToken = null,
        ?int $editingRequestId = null
    ): LocalTournamentJoinRequest {
        abort_unless($this->canSubmitForTeam($user, $team), 403, 'Only the team creator, captain, or admin can submit a join request.');
        abort_if(method_exists($user, 'isLocalBlocked') && $user->isLocalBlocked(), 403, $user->localBlockedMessage());

        if (!$editingRequestId) {
            if (in_array($tournament->status, ['draft', 'cancelled', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'entry_team_id' => 'This tournament is not accepting entries right now.',
                ]);
            }
            if ($tournament->isEntryClosed()) {
                throw ValidationException::withMessages([
                    'entry_team_id' => 'Tournament entries are closed. The entry deadline has passed.',
                ]);
            }
            if ($tournament->isInviteOnly() && !$tournament->hasValidInviteToken($inviteToken)) {
                throw ValidationException::withMessages([
                    'entry_team_id' => 'This is an invite-only tournament. Please use a valid invite link.',
                ]);
            }
        }

        $source = ($inviteToken && $tournament->hasValidInviteToken($inviteToken)) ? 'invite_link' : 'public';
        $isWaitlist = $tournament->isSlotsFull();

        $joinRequest = DB::transaction(function () use (
            $tournament, $team, $user, $captainContactNumber, $selectedPlayerIds, $source, $isWaitlist, $editingRequestId
        ) {
            if ($editingRequestId) {
                $existing = LocalTournamentJoinRequest::where('id', $editingRequestId)
                    ->where('local_tournament_id', $tournament->id)
                    ->where('user_id', $user->id)
                    ->firstOrFail();

                if (!$existing->isPending()) {
                    throw ValidationException::withMessages([
                        'entry_team_id' => 'Selection is locked after organiser acceptance. Contact the organiser manually to make changes.',
                    ]);
                }

                $existing->update([
                    'selected_player_ids' => $selectedPlayerIds,
                    'captain_contact_number' => trim($captainContactNumber),
                ]);

                return $existing;
            }

            $existing = LocalTournamentJoinRequest::where('local_tournament_id', $tournament->id)
                ->where('local_team_id', $team->id)
                ->first();

            if ($existing) {
                if ($existing->status === 'accepted') {
                    throw ValidationException::withMessages([
                        'entry_team_id' => 'This team is already approved in this tournament.',
                    ]);
                }
                if ($existing->status === 'pending') {
                    throw ValidationException::withMessages([
                        'entry_team_id' => 'This team already has a pending request for this tournament.',
                    ]);
                }

                $nextAttempt = ((int) ($existing->attempt_number ?? 1)) + 1;
                if ($nextAttempt > self::MAX_REQUEST_ATTEMPTS) {
                    throw ValidationException::withMessages([
                        'entry_team_id' => 'Maximum number of join requests (' . self::MAX_REQUEST_ATTEMPTS . ') reached for this team.',
                    ]);
                }

                $existing->update([
                    'user_id' => $user->id,
                    'selected_player_ids' => $selectedPlayerIds,
                    'captain_contact_number' => trim($captainContactNumber),
                    'status' => 'pending',
                    'source' => $source,
                    'is_waitlist' => $isWaitlist,
                    'attempt_number' => $nextAttempt,
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                    'withdrawn_at' => null,
                ]);

                return $existing;
            }

            return LocalTournamentJoinRequest::create([
                'local_tournament_id' => $tournament->id,
                'local_team_id' => $team->id,
                'user_id' => $user->id,
                'captain_contact_number' => trim($captainContactNumber),
                'selected_player_ids' => $selectedPlayerIds,
                'status' => 'pending',
                'source' => $source,
                'is_waitlist' => $isWaitlist,
                'attempt_number' => 1,
            ]);
        });

        $selectedNames = $team->members
            ->whereIn('id', $selectedPlayerIds)
            ->pluck('player_name')
            ->values()
            ->all();

        if ($tournament->organizer?->email) {
            try {
                Mail::to($tournament->organizer->email)->send(
                    new TournamentJoinRequestMail(
                        $joinRequest->load(['team', 'tournament', 'user']),
                        $selectedNames,
                        route('local-cricket.tournaments.show', $tournament->slug),
                        $tournament->slotsLeft()
                    )
                );
            } catch (\Throwable $e) {
                // Do not block submission if mail transport fails
            }
        }

        return $joinRequest;
    }

    public function approveRequest(LocalTournament $tournament, LocalTournamentJoinRequest $joinRequest, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        abort_if(method_exists($actor, 'isLocalBlocked') && $actor->isLocalBlocked(), 403, $actor->localBlockedMessage());
        abort_unless((int) $joinRequest->local_tournament_id === (int) $tournament->id, 404);

        DB::transaction(function () use ($tournament, $joinRequest) {
            $locked = LocalTournament::where('id', $tournament->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'approve' => 'Cannot approve requests for a cancelled or completed tournament.',
                ]);
            }

            $activeCount = $locked->teams()
                ->where(function ($q) {
                    $q->whereNull('local_tournament_teams.status')
                        ->orWhereNotIn('local_tournament_teams.status', ['removed', 'withdrawn', 'rejected']);
                })
                ->count();

            if ($locked->max_teams !== null && $activeCount >= (int) $locked->max_teams) {
                throw ValidationException::withMessages([
                    'approve' => 'All team slots are currently full. Wait until a slot opens before approving.',
                ]);
            }

            $joinRequest->update([
                'status' => 'accepted',
                'is_waitlist' => false,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            $team = $joinRequest->team;
            $pivotData = [
                'selected_player_ids' => json_encode($joinRequest->selected_player_ids),
                'source' => $joinRequest->source ?? 'public',
                'status' => 'active',
                'rejection_reason' => null,
                'withdrawal_reason' => null,
                'withdrawal_requested_at' => null,
                'removed_reason' => null,
                'removed_at' => null,
            ];

            if ($locked->teams()->where('local_team_id', $team->id)->exists()) {
                $locked->teams()->updateExistingPivot($team->id, $pivotData);
            } else {
                $locked->teams()->attach($team->id, array_merge($pivotData, [
                    'captain_user_id' => $team->captain_user_id,
                    'vice_captain_user_id' => $team->vice_captain_user_id,
                ]));
            }
        });
    }

    public function rejectRequest(LocalTournament $tournament, LocalTournamentJoinRequest $joinRequest, User $actor, ?string $reason = null): void
    {
        abort_unless($tournament->canManage($actor), 403);
        abort_if(method_exists($actor, 'isLocalBlocked') && $actor->isLocalBlocked(), 403, $actor->localBlockedMessage());
        abort_unless((int) $joinRequest->local_tournament_id === (int) $tournament->id, 404);

        $joinRequest->update([
            'status' => 'rejected',
            'reviewed_at' => now(),
            'rejection_reason' => trim((string) $reason) ?: null,
        ]);
    }

    public function withdrawPendingRequest(LocalTournament $tournament, LocalTournamentJoinRequest $joinRequest, User $actor): void
    {
        abort_unless((int) $joinRequest->local_tournament_id === (int) $tournament->id, 404);
        $isOwner = (int) $joinRequest->user_id === (int) $actor->id;
        $isTeamCaptain = $joinRequest->team && $this->canSubmitForTeam($actor, $joinRequest->team);
        abort_unless($isOwner || $isTeamCaptain, 403);

        if ($joinRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'withdraw' => 'Only pending requests can be withdrawn directly.',
            ]);
        }

        $joinRequest->update([
            'status' => 'withdrawn',
            'withdrawn_at' => now(),
        ]);
    }

    public function requestTeamWithdrawal(LocalTournament $tournament, LocalTeam $team, User $actor, string $reason): void
    {
        abort_unless($this->canSubmitForTeam($actor, $team), 403);
        abort_unless($tournament->teams()->where('local_team_id', $team->id)->exists(), 404);

        $tournament->teams()->updateExistingPivot($team->id, [
            'withdrawal_reason' => trim($reason),
            'withdrawal_requested_at' => now(),
        ]);
    }

    public function approveTeamWithdrawal(LocalTournament $tournament, LocalTeam $team, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);

        $tournament->teams()->updateExistingPivot($team->id, [
            'status' => 'withdrawn',
            'withdrawal_requested_at' => null,
        ]);
    }

    public function declineTeamWithdrawal(LocalTournament $tournament, LocalTeam $team, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);

        $tournament->teams()->updateExistingPivot($team->id, [
            'withdrawal_reason' => null,
            'withdrawal_requested_at' => null,
        ]);
    }

    public function removeApprovedTeam(LocalTournament $tournament, LocalTeam $team, User $actor, string $reason): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'remove_reason' => 'Please provide a reason for removing this team.',
            ]);
        }

        $tournament->teams()->updateExistingPivot($team->id, [
            'status' => 'removed',
            'removed_reason' => $reason,
            'removed_at' => now(),
        ]);
    }

    public function addOrganiserTeam(LocalTournament $tournament, LocalTeam $team, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        abort_unless($this->canSubmitForTeam($actor, $team), 403, 'You can only add a team that you own or captain.');

        DB::transaction(function () use ($tournament, $team) {
            $locked = LocalTournament::where('id', $tournament->id)->lockForUpdate()->firstOrFail();

            $activeCount = $locked->teams()
                ->where(function ($q) {
                    $q->whereNull('local_tournament_teams.status')
                        ->orWhereNotIn('local_tournament_teams.status', ['removed', 'withdrawn', 'rejected']);
                })
                ->count();

            if ($locked->max_teams !== null && $activeCount >= (int) $locked->max_teams) {
                throw ValidationException::withMessages([
                    'organiser_team' => 'All team slots are full.',
                ]);
            }

            $pivotData = [
                'captain_user_id' => $team->captain_user_id,
                'vice_captain_user_id' => $team->vice_captain_user_id,
                'source' => 'organiser_added',
                'status' => 'active',
                'removed_reason' => null,
                'removed_at' => null,
            ];

            if ($locked->teams()->where('local_team_id', $team->id)->exists()) {
                $locked->teams()->updateExistingPivot($team->id, $pivotData);
            } else {
                $locked->teams()->attach($team->id, $pivotData);
            }
        });
    }

    public function closeRegistration(LocalTournament $tournament, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $tournament->update(['registration_closed_at' => now()]);
    }

    public function reopenRegistration(LocalTournament $tournament, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        if ($tournament->entry_deadline !== null && now()->greaterThan($tournament->entry_deadline)) {
            throw ValidationException::withMessages([
                'reopen' => 'Cannot reopen registration because the entry deadline has passed.',
            ]);
        }
        $tournament->update(['registration_closed_at' => null]);
    }

    public function cancelTournament(LocalTournament $tournament, User $actor, string $reason): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Please provide a reason for cancelling the tournament.',
            ]);
        }

        DB::transaction(function () use ($tournament, $reason) {
            $tournament->update([
                'status' => 'cancelled',
                'cancellation_reason' => $reason,
                'cancelled_at' => now(),
                'registration_closed_at' => now(),
            ]);

            $tournament->joinRequests()
                ->where('status', 'pending')
                ->update([
                    'status' => 'expired',
                    'reviewed_at' => now(),
                ]);
        });
    }

    public function regenerateInviteToken(LocalTournament $tournament, User $actor): string
    {
        abort_unless($tournament->canManage($actor), 403);
        $token = Str::random(32);
        $tournament->update([
            'invite_token' => $token,
            'invite_revoked_at' => null,
        ]);

        return $token;
    }

    public function revokeInviteToken(LocalTournament $tournament, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $tournament->update(['invite_revoked_at' => now()]);
    }

    public static function inboxActionCountForUser(?User $user): int
    {
        if (!$user) {
            return 0;
        }
        if (!Schema::hasTable('local_tournament_join_requests') || !Schema::hasTable('local_tournaments')) {
            return 0;
        }

        $managedTournamentIds = LocalTournament::where('organizer_id', $user->id)
            ->when(Schema::hasTable('local_tournament_staff'), function ($q) use ($user) {
                $q->orWhereHas('staff', function ($sq) use ($user) {
                    $sq->where('user_id', $user->id)->where('role', 'co_organiser');
                });
            })
            ->pluck('id');

        if ($managedTournamentIds->isEmpty()) {
            return 0;
        }

        $pendingRequests = LocalTournamentJoinRequest::whereIn('local_tournament_id', $managedTournamentIds)
            ->where('status', 'pending')
            ->count();

        $withdrawalRequests = 0;
        if (Schema::hasColumn('local_tournament_teams', 'withdrawal_requested_at')) {
            $withdrawalRequests = DB::table('local_tournament_teams')
                ->whereIn('local_tournament_id', $managedTournamentIds)
                ->whereNotNull('withdrawal_requested_at')
                ->count();
        }

        return $pendingRequests + $withdrawalRequests;
    }
}
