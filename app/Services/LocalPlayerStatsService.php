<?php

namespace App\Services;

use App\Models\LocalBall;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;

class LocalPlayerStatsService
{
    /**
     * Batch-compute Played / Won / Lost match records for the given player IDs.
     * Mirrors LocalPlayerShow's exact calculation logic without N+1 queries.
     *
     * @param  array<int, int>  $playerIds
     * @return array<int, array{played: int, won: int, lost: int}>
     */
    public static function computeMatchRecords(array $playerIds): array
    {
        $playerIds = array_values(array_unique(array_filter(array_map('intval', $playerIds))));
        if (empty($playerIds)) {
            return [];
        }

        $records = [];
        $teamIdsByUser = [];
        $matchIdsByUser = [];

        foreach ($playerIds as $pid) {
            $records[$pid] = ['played' => 0, 'won' => 0, 'lost' => 0];
            $teamIdsByUser[$pid] = [];
            $matchIdsByUser[$pid] = [];
        }

        $memberRows = LocalTeamMember::query()
            ->whereIn('user_id', $playerIds)
            ->get(['id', 'local_team_id', 'user_id']);

        $memberToUser = [];
        $allMemberIds = [];
        foreach ($memberRows as $row) {
            $uid = (int) $row->user_id;
            $mid = (int) $row->id;
            $tid = (int) $row->local_team_id;
            $memberToUser[$mid] = $uid;
            $allMemberIds[] = $mid;
            $teamIdsByUser[$uid][$tid] = $tid;
        }

        $roleTeams = LocalTeam::query()
            ->where(function ($q) use ($playerIds) {
                $q->whereIn('created_by', $playerIds)
                    ->orWhereIn('created_by_user_id', $playerIds)
                    ->orWhereIn('admin_user_id', $playerIds)
                    ->orWhereIn('captain_user_id', $playerIds)
                    ->orWhereIn('vice_captain_user_id', $playerIds);
            })
            ->get(['id', 'created_by', 'created_by_user_id', 'admin_user_id', 'captain_user_id', 'vice_captain_user_id']);

        foreach ($roleTeams as $team) {
            $tid = (int) $team->id;
            foreach (['created_by', 'created_by_user_id', 'admin_user_id', 'captain_user_id', 'vice_captain_user_id'] as $col) {
                $uid = (int) ($team->{$col} ?? 0);
                if ($uid && isset($teamIdsByUser[$uid])) {
                    $teamIdsByUser[$uid][$tid] = $tid;
                }
            }
        }

        $allMatchIds = [];

        if (! empty($allMemberIds)) {
            $ballRows = LocalBall::query()
                ->where(function ($q) use ($allMemberIds) {
                    $q->whereIn('striker_member_id', $allMemberIds)
                        ->orWhereIn('non_striker_member_id', $allMemberIds)
                        ->orWhereIn('bowler_member_id', $allMemberIds)
                        ->orWhereIn('dismissed_member_id', $allMemberIds)
                        ->orWhereIn('fielder_member_id', $allMemberIds);
                })
                ->select([
                    'local_match_id',
                    'striker_member_id',
                    'non_striker_member_id',
                    'bowler_member_id',
                    'dismissed_member_id',
                    'fielder_member_id',
                ])
                ->distinct()
                ->get();

            foreach ($ballRows as $b) {
                $matchId = (int) $b->local_match_id;
                foreach (['striker_member_id', 'non_striker_member_id', 'bowler_member_id', 'dismissed_member_id', 'fielder_member_id'] as $col) {
                    $mid = (int) ($b->{$col} ?? 0);
                    if ($mid && isset($memberToUser[$mid])) {
                        $uid = $memberToUser[$mid];
                        $matchIdsByUser[$uid][$matchId] = $matchId;
                        $allMatchIds[$matchId] = $matchId;
                    }
                }
            }
        }

        $completedMatches = LocalMatch::query()
            ->whereIn('status', [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_WALKOVER])
            ->where(function ($q) use ($allMatchIds, $playerIds, $allMemberIds) {
                $hasCondition = false;
                if (! empty($allMatchIds)) {
                    $q->whereIn('id', array_values($allMatchIds));
                    $hasCondition = true;
                }

                $roleClosure = function ($rq) use ($playerIds, $allMemberIds) {
                    $rq->whereIn('team_a_captain_id', $playerIds)
                        ->orWhereIn('team_a_vice_captain_id', $playerIds)
                        ->orWhereIn('team_b_captain_id', $playerIds)
                        ->orWhereIn('team_b_vice_captain_id', $playerIds)
                        ->orWhereIn('man_of_match_user_id', $playerIds)
                        ->orWhereIn('man_of_the_match_player_id', $playerIds);
                    if (! empty($allMemberIds)) {
                        $rq->orWhereIn('man_of_match_member_id', $allMemberIds);
                    }
                };

                if ($hasCondition) {
                    $q->orWhere($roleClosure);
                } else {
                    $q->where($roleClosure);
                }
            })
            ->get([
                'id',
                'team_a_id',
                'team_b_id',
                'team_a_captain_id',
                'team_a_vice_captain_id',
                'team_b_captain_id',
                'team_b_vice_captain_id',
                'winner_team_id',
                'man_of_match_user_id',
                'man_of_the_match_player_id',
                'man_of_match_member_id',
            ]);

        foreach ($completedMatches as $m) {
            $matchId = (int) $m->id;
            foreach (['team_a_captain_id', 'team_a_vice_captain_id', 'team_b_captain_id', 'team_b_vice_captain_id', 'man_of_match_user_id', 'man_of_the_match_player_id'] as $col) {
                $uid = (int) ($m->{$col} ?? 0);
                if ($uid && isset($matchIdsByUser[$uid])) {
                    $matchIdsByUser[$uid][$matchId] = $matchId;
                }
            }
            $momMid = (int) ($m->man_of_match_member_id ?? 0);
            if ($momMid && isset($memberToUser[$momMid])) {
                $uid = $memberToUser[$momMid];
                $matchIdsByUser[$uid][$matchId] = $matchId;
            }
        }

        $matchesById = $completedMatches->keyBy('id');

        foreach ($playerIds as $pid) {
            $pTeamIds = $teamIdsByUser[$pid];
            foreach ($matchIdsByUser[$pid] as $matchId) {
                $m = $matchesById->get($matchId);
                if (! $m) {
                    continue;
                }

                $records[$pid]['played']++;

                if (! $m->winner_team_id) {
                    continue;
                }

                $myTeamId = null;
                if ((int) $m->team_a_captain_id === $pid || (int) $m->team_a_vice_captain_id === $pid) {
                    $myTeamId = (int) $m->team_a_id;
                } elseif ((int) $m->team_b_captain_id === $pid || (int) $m->team_b_vice_captain_id === $pid) {
                    $myTeamId = (int) $m->team_b_id;
                } else {
                    $inA = isset($pTeamIds[(int) $m->team_a_id]);
                    $inB = isset($pTeamIds[(int) $m->team_b_id]);
                    if ($inA && ! $inB) {
                        $myTeamId = (int) $m->team_a_id;
                    } elseif ($inB && ! $inA) {
                        $myTeamId = (int) $m->team_b_id;
                    }
                }

                if ($myTeamId !== null) {
                    if ((int) $m->winner_team_id === $myTeamId) {
                        $records[$pid]['won']++;
                    } else {
                        $records[$pid]['lost']++;
                    }
                }
            }
        }

        return $records;
    }
}
