<?php

namespace App\Policies;

use App\Models\LocalMatch;
use App\Models\User;

class LocalMatchPolicy
{
    public function editVenue(User $user, LocalMatch $match): bool
    {
        if ($match->isTournament()) {
            return (int) $user->id === (int) ($match->organizer_id ?: $match->tournament?->organizer_id);
        }

        return (int) $user->id === (int) $match->creator_id;
    }

    public function directCancelOrReschedule(User $user, LocalMatch $match): bool
    {
        if ($match->toss_status === LocalMatch::TOSS_COMPLETED) {
            return false;
        }

        if (in_array($match->status, [
            LocalMatch::STATUS_LIVE,
            LocalMatch::STATUS_INNINGS_BREAK,
            LocalMatch::STATUS_PENDING_CONFIRMATION,
            LocalMatch::STATUS_DISPUTED,
            LocalMatch::STATUS_COMPLETED,
            LocalMatch::STATUS_CANCELLED,
        ], true)) {
            return false;
        }

        return $this->editVenue($user, $match);
    }

    public function requestChange(User $user, LocalMatch $match): bool
    {
        if ($match->toss_status === LocalMatch::TOSS_COMPLETED) {
            return false;
        }

        if (in_array($match->status, [
            LocalMatch::STATUS_LIVE,
            LocalMatch::STATUS_INNINGS_BREAK,
            LocalMatch::STATUS_PENDING_CONFIRMATION,
            LocalMatch::STATUS_DISPUTED,
            LocalMatch::STATUS_COMPLETED,
            LocalMatch::STATUS_CANCELLED,
        ], true)) {
            return false;
        }

        if ($match->isTournament()) {
            $teamACap = (int) ($match->team_a_captain_id ?: $match->teamA?->captain_user_id);
            $teamBCap = (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id);

            return in_array((int) $user->id, array_filter([$teamACap, $teamBCap]), true);
        }

        $opponentCap = (int) ($match->team_b_captain_id ?: $match->teamB?->captain_user_id);

        return $opponentCap > 0 && (int) $user->id === $opponentCap;
    }

    public function reviewChangeRequest(User $user, LocalMatch $match): bool
    {
        return $this->editVenue($user, $match);
    }

    public function isAssignedScorer(User $user, LocalMatch $match): bool
    {
        if ($match->scorer_id && (int) $user->id === (int) $match->scorer_id) {
            return true;
        }

        return $match->scorers->pluck('user_id')->contains((int) $user->id);
    }

    public function manageStreaming(User $user, LocalMatch $match): bool
    {
        return $this->editVenue($user, $match) || $this->isAssignedScorer($user, $match);
    }

    public function updateManOfMatch(User $user, LocalMatch $match): bool
    {
        return $this->editVenue($user, $match) || $this->isAssignedScorer($user, $match);
    }
}
