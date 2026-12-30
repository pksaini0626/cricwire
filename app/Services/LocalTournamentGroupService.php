<?php

namespace App\Services;

use App\Models\LocalMatch;
use App\Models\LocalTournament;
use App\Models\LocalTournamentGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalTournamentGroupService
{
    public const MIN_GROUPS = 2;
    public const MAX_GROUPS = 8;

    public function createGroups(LocalTournament $tournament, int $count, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        if ($count < self::MIN_GROUPS) {
            throw ValidationException::withMessages(['groups' => 'At least 2 groups are required.']);
        }
        if ($count > self::MAX_GROUPS) {
            throw ValidationException::withMessages(['groups' => 'A maximum of 8 groups is allowed.']);
        }

        $existingIds = $tournament->groups()->pluck('id');
        if ($existingIds->isNotEmpty()
            && LocalMatch::where('tournament_id', $tournament->id)->whereNotNull('group_id')->exists()) {
            throw ValidationException::withMessages(['groups' => 'Groups cannot be recreated because matches are already assigned to groups.']);
        }

        DB::transaction(function () use ($tournament, $count, $existingIds) {
            if ($existingIds->isNotEmpty()) {
                DB::table('local_tournament_teams')
                    ->where('local_tournament_id', $tournament->id)
                    ->whereIn('group_id', $existingIds)
                    ->update(['group_id' => null]);
                LocalTournamentGroup::where('local_tournament_id', $tournament->id)->delete();
            }

            for ($i = 1; $i <= $count; $i++) {
                LocalTournamentGroup::create([
                    'local_tournament_id' => $tournament->id,
                    'name' => 'Group ' . chr(64 + $i),
                    'display_order' => $i,
                ]);
            }
        });
    }

    public function renameGroup(LocalTournament $tournament, int $groupId, string $name, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 50) {
            throw ValidationException::withMessages(['group_name' => 'Group name is required (max 50 characters).']);
        }

        $group = LocalTournamentGroup::where('local_tournament_id', $tournament->id)->findOrFail($groupId);
        $group->update(['name' => $name]);
    }

    public function deleteGroup(LocalTournament $tournament, int $groupId, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        $group = LocalTournamentGroup::where('local_tournament_id', $tournament->id)->findOrFail($groupId);
        if (LocalMatch::where('tournament_id', $tournament->id)->where('group_id', $group->id)->exists()) {
            throw ValidationException::withMessages(['groups' => 'This group has matches assigned and cannot be deleted.']);
        }

        DB::transaction(function () use ($tournament, $group) {
            DB::table('local_tournament_teams')
                ->where('local_tournament_id', $tournament->id)
                ->where('group_id', $group->id)
                ->update(['group_id' => null]);
            $group->delete();
        });
    }

    public function assignTeam(LocalTournament $tournament, int $teamId, ?int $groupId, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        $pivot = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->where('local_team_id', $teamId)
            ->first();

        if (!$pivot || in_array($pivot->status ?? 'active', ['removed', 'withdrawn', 'rejected'], true)) {
            throw ValidationException::withMessages(['groups' => 'Only approved teams can be assigned to a group.']);
        }

        if ($groupId !== null) {
            $exists = LocalTournamentGroup::where('local_tournament_id', $tournament->id)->where('id', $groupId)->exists();
            if (!$exists) {
                throw ValidationException::withMessages(['groups' => 'Selected group does not belong to this tournament.']);
            }
        }

        DB::table('local_tournament_teams')
            ->where('id', $pivot->id)
            ->update(['group_id' => $groupId]);
    }

    public function distributeAuto(LocalTournament $tournament, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        $groups = $tournament->groups()->get()->values();
        $teams = DB::table('local_tournament_teams')
            ->where('local_tournament_id', $tournament->id)
            ->whereNotIn('status', ['removed', 'withdrawn', 'rejected'])
            ->orderBy('id')
            ->get(['id']);

        if ($groups->count() < self::MIN_GROUPS) {
            throw ValidationException::withMessages(['groups' => 'Create at least 2 groups before distributing teams.']);
        }
        if ($teams->count() < $groups->count()) {
            throw ValidationException::withMessages(['groups' => 'Approved teams are fewer than the number of groups. Add more teams or reduce groups.']);
        }

        DB::transaction(function () use ($teams, $groups) {
            $index = 0;
            foreach ($teams as $team) {
                $group = $groups[$index % $groups->count()];
                DB::table('local_tournament_teams')
                    ->where('id', $team->id)
                    ->update(['group_id' => $group->id]);
                $index++;
            }
        });
    }

    public function setQualifiersPerGroup(LocalTournament $tournament, ?int $count, User $actor): void
    {
        abort_unless($tournament->canManage($actor), 403);
        $this->ensureGroupsUnlocked($tournament);

        if ($count === null || $count < 1) {
            $tournament->update(['qualifiers_per_group' => null]);
            return;
        }

        $groups = $tournament->groups()->get();
        if ($groups->count() < self::MIN_GROUPS) {
            throw ValidationException::withMessages(['qualifiers' => 'Create at least 2 groups before setting qualifiers.']);
        }

        $smallestGroup = PHP_INT_MAX;
        foreach ($groups as $g) {
            $size = DB::table('local_tournament_teams')
                ->where('local_tournament_id', $tournament->id)
                ->where('group_id', $g->id)
                ->whereNotIn('status', ['removed', 'withdrawn', 'rejected'])
                ->count();
            $smallestGroup = min($smallestGroup, $size);
        }

        if ($smallestGroup < 1) {
            throw ValidationException::withMessages(['qualifiers' => 'Assign teams to every group before setting qualifiers.']);
        }
        if ($count > $smallestGroup) {
            throw ValidationException::withMessages(['qualifiers' => "Qualifiers per group cannot exceed the smallest group size ({$smallestGroup})."]);
        }

        $tournament->update(['qualifiers_per_group' => $count]);
    }

    public function hasGeneratedFixtures(LocalTournament $tournament): bool
    {
        return LocalMatch::where('tournament_id', $tournament->id)
            ->whereIn('stage_type', ['group', 'league'])
            ->exists();
    }

    private function ensureGroupsUnlocked(LocalTournament $tournament): void
    {
        if ($this->hasGeneratedFixtures($tournament)) {
            throw ValidationException::withMessages([
                'groups' => 'Groups are locked because fixture matches have been generated. Delete the fixtures to edit groups.',
            ]);
        }
    }
}
