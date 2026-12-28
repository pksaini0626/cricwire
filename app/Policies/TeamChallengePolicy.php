<?php

namespace App\Policies;

use App\Models\TeamChallenge;
use App\Models\User;

class TeamChallengePolicy
{
    public function view(?User $user, TeamChallenge $challenge): bool
    {
        if (! $user) {
            return $challenge->mode === TeamChallenge::MODE_OPEN
                && in_array($challenge->status, [
                    TeamChallenge::STATUS_OPEN,
                    TeamChallenge::STATUS_EXPIRED,
                    TeamChallenge::STATUS_CANCELLED,
                ], true);
        }

        if (TeamChallenge::isLeadership($challenge->challengerTeam, $user)) {
            return true;
        }

        if ((int) $challenge->created_by_user_id === (int) $user->id) {
            return true;
        }

        // Before captain approval, only challenger leadership and creator can view
        if ($challenge->status === TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL) {
            return false;
        }

        if (
            $challenge->mode === TeamChallenge::MODE_OPEN
            && in_array($challenge->status, [
                TeamChallenge::STATUS_OPEN,
                TeamChallenge::STATUS_EXPIRED,
                TeamChallenge::STATUS_CANCELLED,
            ], true)
        ) {
            return true;
        }

        if ($challenge->opponentTeam && TeamChallenge::isLeadership($challenge->opponentTeam, $user)) {
            return true;
        }

        // Tentative or accepted squad members can view basic details
        if (TeamChallenge::isMember($challenge->challengerTeam, $user)) {
            return true;
        }

        if ($challenge->opponentTeam && TeamChallenge::isMember($challenge->opponentTeam, $user)) {
            return true;
        }

        return false;
    }

    public function approveCaptain(User $user, TeamChallenge $challenge): bool
    {
        return $challenge->status === TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL
            && TeamChallenge::isCaptainOrCreator($challenge->challengerTeam, $user);
    }

    public function respondAsOpponent(User $user, TeamChallenge $challenge): bool
    {
        return $challenge->mode === TeamChallenge::MODE_DIRECT
            && in_array($challenge->status, [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED], true)
            && $challenge->opponentTeam
            && TeamChallenge::isLeadership($challenge->opponentTeam, $user);
    }

    public function respondToCounter(User $user, TeamChallenge $challenge): bool
    {
        return $challenge->mode === TeamChallenge::MODE_DIRECT
            && $challenge->status === TeamChallenge::STATUS_COUNTERED
            && TeamChallenge::isLeadership($challenge->challengerTeam, $user);
    }

    public function cancel(User $user, TeamChallenge $challenge): bool
    {
        if (in_array($challenge->status, [
            TeamChallenge::STATUS_DECLINED,
            TeamChallenge::STATUS_REJECTED_BY_CAPTAIN,
            TeamChallenge::STATUS_CANCELLED,
            TeamChallenge::STATUS_EXPIRED,
        ], true)) {
            return false;
        }

        if ($challenge->status === TeamChallenge::STATUS_ACCEPTED) {
            return TeamChallenge::isLeadership($challenge->challengerTeam, $user)
                || ($challenge->opponentTeam && TeamChallenge::isLeadership($challenge->opponentTeam, $user));
        }

        return (int) $challenge->created_by_user_id === (int) $user->id
            || TeamChallenge::isLeadership($challenge->challengerTeam, $user);
    }
}
