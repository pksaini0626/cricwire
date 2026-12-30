<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Services\LocalCricketNrrService;
use App\Services\LocalTournamentKnockoutService;
use App\Services\LocalTournamentFixtureService;
use App\Services\LocalTournamentGroupService;
use App\Services\LocalTournamentJoinService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalTournamentManage extends Component
{
    public LocalTournament $tournament;
    public array $rejectReasons = [];
    public ?int $removeTeamId = null;
    public string $removeReason = '';
    public ?int $organiserTeamId = null;
    public string $cancelReason = '';
    public bool $showCancelModal = false;
    public string $joinMode = 'public';
    public string $contactName = '';
    public string $contactNumber = '';
    public string $contactVisibility = 'logged_in';
    public bool $shareAbandonedPoints = true;
    public ?string $flashMessage = null;
    public ?string $errorMessage = null;
    public int $groupCount = 2;
    public array $groupNames = [];
    public array $teamGroups = [];
    public ?int $qualifiersPerGroup = null;
    public string $fixtureMode = 'league';
    public string $fixtureStartAt = '';
    public array $fixturePreview = [];
    public array $fixtureEdits = [];
    public int $pointsWin = 2;
    public int $pointsTie = 1;
    public int $pointsNr = 1;
    public int $pointsLoss = 0;
    public array $tiebreakerOrder = [];
    public ?string $pointsFlashMessage = null;
    public string $knockoutStartAt = '';
    public int $knockoutPerDay = 2;
    public int $knockoutGapHours = 3;
    public bool $knockoutUseAuto = true;
    public array $knockoutManualPairs = [];
    public bool $knockoutConfirmPending = false;
    public ?string $knockoutFlashMessage = null;

    public function mount(string $slug): void
    {
        $this->tournament = LocalTournament::with(['organizer', 'teams', 'joinRequests.team.members', 'joinRequests.user'])
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($this->tournament->canManage(auth()->user()), 403, 'Only the tournament organiser can manage this tournament.');

        $this->joinMode = $this->tournament->join_mode ?: 'public';
        $this->contactName = (string) ($this->tournament->organizer_contact_name ?? '');
        $this->contactNumber = (string) ($this->tournament->organizer_contact_number ?? '');
        $this->contactVisibility = $this->tournament->organizer_contact_visibility ?: 'logged_in';
        $this->shareAbandonedPoints = (bool) ($this->tournament->share_abandoned_no_result_points ?? true);
        $this->hydratePointsConfig();
    }

    protected function hydratePointsConfig(): void
    {
        $config = is_array($this->tournament->points_config) ? $this->tournament->points_config : [];
        $this->pointsWin = (int) ($config['win'] ?? 2);
        $this->pointsTie = (int) ($config['tie'] ?? 1);
        $this->pointsNr = (int) ($config['nr'] ?? 1);
        $this->pointsLoss = (int) ($config['loss'] ?? 0);
        $this->tiebreakerOrder = app(LocalCricketNrrService::class)->tiebreakerOrder($this->tournament);
    }

    public function savePointsConfig(): void
    {
        $this->errorMessage = null;
        $this->pointsFlashMessage = null;

        $this->validate([
            'pointsWin' => ['required', 'integer', 'min:0', 'max:10'],
            'pointsTie' => ['required', 'integer', 'min:0', 'max:10'],
            'pointsNr' => ['required', 'integer', 'min:0', 'max:10'],
            'pointsLoss' => ['required', 'integer', 'min:-5', 'max:5'],
            'tiebreakerOrder' => ['required', 'array', 'min:1'],
            'tiebreakerOrder.*' => ['required', 'in:'.implode(',', array_keys(LocalCricketNrrService::TIEBREAKER_LABELS))],
        ]);

        $order = array_values(array_unique($this->tiebreakerOrder));

        $this->tournament->update([
            'points_config' => [
                'win' => (int) $this->pointsWin,
                'tie' => (int) $this->pointsTie,
                'nr' => (int) $this->pointsNr,
                'loss' => (int) $this->pointsLoss,
            ],
            'tiebreaker_order' => $order,
        ]);

        app(LocalCricketNrrService::class)->recalculateTournamentStandings($this->tournament->fresh());
        $this->pointsFlashMessage = 'Points settings saved and points table recalculated.';
        $this->refreshData();
        $this->hydratePointsConfig();
    }

    public function recalculateStandings(): void
    {
        $this->errorMessage = null;
        $this->pointsFlashMessage = null;
        app(LocalCricketNrrService::class)->recalculateTournamentStandings($this->tournament->fresh());
        $this->pointsFlashMessage = 'Points table recalculated.';
        $this->refreshData();
    }

    public function moveTiebreaker(int $index, int $direction): void
    {
        $order = array_values($this->tiebreakerOrder);
        $target = $index + $direction;
        if (! isset($order[$index], $order[$target])) {
            return;
        }
        [$order[$index], $order[$target]] = [$order[$target], $order[$index]];
        $this->tiebreakerOrder = $order;
    }

    public function approveRequest(int $requestId): void
    {
        $this->errorMessage = null;
        $req = LocalTournamentJoinRequest::with('team')
            ->where('local_tournament_id', $this->tournament->id)
            ->findOrFail($requestId);

        try {
            app(LocalTournamentJoinService::class)->approveRequest($this->tournament, $req, auth()->user());
            $this->flashMessage = "{$req->team?->name} has been approved.";
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function rejectRequest(int $requestId): void
    {
        $this->errorMessage = null;
        $req = LocalTournamentJoinRequest::with('team')
            ->where('local_tournament_id', $this->tournament->id)
            ->findOrFail($requestId);

        app(LocalTournamentJoinService::class)->rejectRequest(
            $this->tournament,
            $req,
            auth()->user(),
            $this->rejectReasons[$requestId] ?? null
        );
        $this->flashMessage = "{$req->team?->name} has been rejected.";
        unset($this->rejectReasons[$requestId]);
        $this->refreshData();
    }

    public function openRemoveModal(int $teamId): void
    {
        $this->removeTeamId = $teamId;
        $this->removeReason = '';
    }

    public function confirmRemoveTeam(): void
    {
        if (!$this->removeTeamId) {
            return;
        }
        $team = LocalTeam::findOrFail($this->removeTeamId);
        try {
            app(LocalTournamentJoinService::class)->removeApprovedTeam($this->tournament, $team, auth()->user(), $this->removeReason);
            $this->flashMessage = "{$team->name} removed from active teams.";
            $this->removeTeamId = null;
            $this->removeReason = '';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function addMyTeam(): void
    {
        $this->errorMessage = null;
        if (!$this->organiserTeamId) {
            return;
        }
        $user = auth()->user();
        $team = LocalTeam::findOrFail($this->organiserTeamId);
        if (!$team->isAdmin($user) && !$team->isCaptainUserId($user?->id)) {
            $this->errorMessage = 'Direct add band hai. Baki teams ko Browse and Invite Teams page se invite bhejo.';
            return;
        }
        try {
            app(LocalTournamentJoinService::class)->addOrganiserTeam($this->tournament, $team, $user);
            $this->flashMessage = "{$team->name} added as Organiser Team.";
            $this->organiserTeamId = null;
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function closeRegistration(): void
    {
        app(LocalTournamentJoinService::class)->closeRegistration($this->tournament, auth()->user());
        $this->flashMessage = 'Registration closed.';
        $this->refreshData();
    }

    public function reopenRegistration(): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentJoinService::class)->reopenRegistration($this->tournament, auth()->user());
            $this->flashMessage = 'Registration reopened.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function regenerateInvite(): void
    {
        app(LocalTournamentJoinService::class)->regenerateInviteToken($this->tournament, auth()->user());
        $this->flashMessage = 'New invite link generated. Old link no longer works.';
        $this->refreshData();
    }

    public function revokeInvite(): void
    {
        app(LocalTournamentJoinService::class)->revokeInviteToken($this->tournament, auth()->user());
        $this->flashMessage = 'Invite link revoked.';
        $this->refreshData();
    }

    public function saveSettings(): void
    {
        $this->validate([
            'joinMode' => ['required', 'in:public,invite_only,both'],
            'contactName' => ['nullable', 'string', 'max:120'],
            'contactNumber' => ['nullable', 'string', 'max:30'],
            'contactVisibility' => ['required', 'in:everyone,logged_in,hidden'],
        ]);

        $oldShare = (bool) ($this->tournament->share_abandoned_no_result_points ?? true);
        if ($oldShare !== $this->shareAbandonedPoints) {
            \App\Models\LocalMatch::query()
                ->where('tournament_id', $this->tournament->id)
                ->whereIn('status', ['abandoned', 'no_result'])
                ->whereNull('share_points_snapshot')
                ->update(['share_points_snapshot' => $oldShare]);
        }

        $this->tournament->update([
            'join_mode' => $this->joinMode,
            'organizer_contact_name' => $this->contactName ?: null,
            'organizer_contact_number' => $this->contactNumber ?: null,
            'organizer_contact_visibility' => $this->contactVisibility,
            'share_abandoned_no_result_points' => $this->shareAbandonedPoints,
        ]);
        $this->flashMessage = 'Tournament settings updated.';
        $this->refreshData();
    }

    public function cancelTournament(): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentJoinService::class)->cancelTournament($this->tournament, auth()->user(), $this->cancelReason);
            $this->showCancelModal = false;
            $this->flashMessage = 'Tournament cancelled. Pending requests have been expired.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function createGroups(): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentGroupService::class)->createGroups($this->tournament, (int) $this->groupCount, auth()->user());
            $this->flashMessage = 'Groups created.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function saveGroupName(int $groupId): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentGroupService::class)->renameGroup($this->tournament, $groupId, (string) ($this->groupNames[$groupId] ?? ''), auth()->user());
            $this->flashMessage = 'Group renamed.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function deleteGroup(int $groupId): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentGroupService::class)->deleteGroup($this->tournament, $groupId, auth()->user());
            $this->flashMessage = 'Group deleted.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function assignTeamToGroup(int $teamId): void
    {
        $this->errorMessage = null;
        $value = $this->teamGroups[$teamId] ?? '';
        $groupId = $value === '' ? null : (int) $value;
        try {
            app(LocalTournamentGroupService::class)->assignTeam($this->tournament, $teamId, $groupId, auth()->user());
            $this->flashMessage = 'Team group updated.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function distributeGroups(): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentGroupService::class)->distributeAuto($this->tournament, auth()->user());
            $this->flashMessage = 'Approved teams distributed across groups.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function saveQualifiers(): void
    {
        $this->errorMessage = null;
        try {
            $count = $this->qualifiersPerGroup === null || $this->qualifiersPerGroup === '' ? null : (int) $this->qualifiersPerGroup;
            app(LocalTournamentGroupService::class)->setQualifiersPerGroup($this->tournament, $count, auth()->user());
            $this->flashMessage = 'Qualifiers per group saved.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function previewFixtures(): void
    {
        $this->errorMessage = null;
        try {
            $fixtures = app(LocalTournamentFixtureService::class)->preview($this->tournament, $this->fixtureMode);
            $names = $this->tournament->teams->pluck('name', 'id');
            $this->fixturePreview = array_map(fn ($f) => [
                'group_name' => $f['group_name'],
                'round_number' => $f['round_number'],
                'team_a' => $names[$f['team_a_id']] ?? 'Team ' . $f['team_a_id'],
                'team_b' => $names[$f['team_b_id']] ?? 'Team ' . $f['team_b_id'],
            ], $fixtures);
        } catch (ValidationException $e) {
            $this->fixturePreview = [];
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function createFixtures(): void
    {
        $this->errorMessage = null;
        try {
            $startAt = $this->fixtureStartAt !== '' ? $this->fixtureStartAt : ($this->tournament->start_date?->format('Y-m-d') . ' 08:00');
            $count = app(LocalTournamentFixtureService::class)->createFixtures($this->tournament, $this->fixtureMode, $startAt, auth()->user());
            $this->fixturePreview = [];
            $this->flashMessage = $count . ' fixture matches generated. Groups are now locked.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function deleteFixture(int $matchId): void
    {
        $this->errorMessage = null;
        try {
            app(LocalTournamentFixtureService::class)->deleteFixture($this->tournament, $matchId, auth()->user());
            $this->flashMessage = 'Fixture deleted.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function saveFixtureSchedule(int $matchId): void
    {
        $this->errorMessage = null;
        try {
            $edit = $this->fixtureEdits[$matchId] ?? [];
            app(LocalTournamentFixtureService::class)->updateFixtureSchedule(
                $this->tournament,
                $matchId,
                (string) ($edit['scheduled_at'] ?? ''),
                (string) ($edit['ground_name'] ?? ''),
                auth()->user()
            );
            $this->flashMessage = 'Fixture schedule updated.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function previewKnockout(): void
    {
        $this->errorMessage = null;
        $this->knockoutConfirmPending = false;
        try {
            $pairs = null;
            if (! $this->knockoutUseAuto) {
                $pairs = $this->knockoutManualPairs;
                app(LocalTournamentKnockoutService::class)->validateManualPairs($this->tournament, $pairs);
            }
            app(LocalTournamentKnockoutService::class)->preview($this->tournament, $pairs);
            if ($this->knockoutUseAuto) {
                $auto = app(LocalTournamentKnockoutService::class)->preview($this->tournament, null);
                $first = $auto[0]['matches'] ?? [];
                $this->knockoutManualPairs = [];
                foreach ($first as $m) {
                    $this->knockoutManualPairs[] = [
                        'a' => $m['a']['team_id'] ?? '',
                        'b' => $m['b']['team_id'] ?? '',
                    ];
                }
            }
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function updatedKnockoutUseAuto(): void
    {
        if ($this->knockoutUseAuto) {
            $this->knockoutManualPairs = [];
            $this->previewKnockout();
        }
    }

    public function createKnockout(): void
    {
        $this->errorMessage = null;
        $this->knockoutFlashMessage = null;
        try {
            $startAt = $this->knockoutStartAt !== '' ? $this->knockoutStartAt : ($this->tournament->start_date?->format('Y-m-d') . ' 10:00');
            $count = app(LocalTournamentKnockoutService::class)->createBracket($this->tournament, auth()->user(), [
                'start_at' => $startAt,
                'matches_per_day' => $this->knockoutPerDay,
                'gap_hours' => $this->knockoutGapHours,
                'pairs' => $this->knockoutUseAuto ? null : $this->knockoutManualPairs,
                'confirmed_pending' => $this->knockoutConfirmPending,
            ]);
            $this->knockoutConfirmPending = false;
            $this->knockoutFlashMessage = 'Knockout bracket generated with ' . $count . ' matches.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $errors = $e->errors();
            if (isset($errors['knockout_confirm'])) {
                $this->knockoutConfirmPending = true;
            }
            $this->errorMessage = collect($errors)->flatten()->first();
        }
    }

    public function deleteKnockout(): void
    {
        $this->errorMessage = null;
        $this->knockoutFlashMessage = null;
        try {
            $count = app(LocalTournamentKnockoutService::class)->deleteBracket($this->tournament, auth()->user());
            $this->knockoutConfirmPending = false;
            $this->knockoutManualPairs = [];
            $this->knockoutFlashMessage = $count . ' knockout matches deleted.';
            $this->refreshData();
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    private function refreshData(): void
    {
        $this->teamGroups = [];
        $this->groupNames = [];
        $this->qualifiersPerGroup = null;
        $this->fixtureEdits = [];
        $this->tournament = LocalTournament::with(['organizer', 'teams', 'joinRequests.team.members', 'joinRequests.user'])
            ->findOrFail($this->tournament->id);
    }

    public function render()
    {
        $pendingRequests = $this->tournament->joinRequests->where('status', 'pending')->values();
        $approvedTeams = $this->tournament->teams->filter(function ($t) {
            $st = $t->pivot->status ?? 'active';
            return !in_array($st, ['removed', 'withdrawn', 'rejected'], true);
        })->values();

        $myTeams = LocalTeam::where(function ($q) {
            $q->where('created_by', auth()->id())
                ->orWhere('created_by_user_id', auth()->id())
                ->orWhere('captain_user_id', auth()->id());
        })->orderBy('name')->get();

        $inviteUrl = ($this->tournament->invite_token && !$this->tournament->invite_revoked_at)
            ? route('local-cricket.tournaments.show', ['slug' => $this->tournament->slug, 'invite' => $this->tournament->invite_token])
            : null;

        foreach ($approvedTeams as $t) {
            if (!array_key_exists($t->id, $this->teamGroups)) {
                $this->teamGroups[$t->id] = $t->pivot->group_id ?? '';
            }
        }
        $groups = $this->tournament->groups()->get();
        foreach ($groups as $g) {
            if (!array_key_exists($g->id, $this->groupNames)) {
                $this->groupNames[$g->id] = $g->name;
            }
        }
        if ($this->qualifiersPerGroup === null) {
            $this->qualifiersPerGroup = $this->tournament->qualifiers_per_group;
        }

        $fixtureService = app(LocalTournamentFixtureService::class);
        $fixtures = $fixtureService->fixtures($this->tournament);
        foreach ($fixtures as $fx) {
            if (!array_key_exists($fx->id, $this->fixtureEdits)) {
                $this->fixtureEdits[$fx->id] = [
                    'scheduled_at' => $fx->scheduled_at ? $fx->scheduled_at->timezone('Asia/Kolkata')->format('Y-m-d\TH:i') : '',
                    'ground_name' => $fx->ground_name ?? '',
                ];
            }
        }
        if ($this->fixtureStartAt === '') {
            $this->fixtureStartAt = ($this->tournament->start_date?->format('Y-m-d') ?? now('Asia/Kolkata')->format('Y-m-d')) . 'T08:00';
        }
        if ($this->knockoutStartAt === '') {
            $this->knockoutStartAt = now('Asia/Kolkata')->format('Y-m-d') . 'T10:00';
        }

        $nrrService = app(LocalCricketNrrService::class);
        $standingsTabs = $nrrService->standingsGroups($this->tournament);
        $standingsGroupCount = max(1, $groups->count());
        $standingsPerGroup = (int) ($this->tournament->qualifiers_per_group ?? 0);
        foreach ($standingsTabs as $tabIndex => $tabData) {
            $standingsTabs[$tabIndex]['qualify'] = $tabData['key'] === 'overall'
                ? ($standingsPerGroup > 0 ? $standingsPerGroup * $standingsGroupCount : 0)
                : $standingsPerGroup;
        }

        $knockoutService = app(LocalTournamentKnockoutService::class);
        $knockoutPreview = [];
        if (! $knockoutService->hasBracket($this->tournament)) {
            try {
                $knockoutPreview = $knockoutService->preview(
                    $this->tournament,
                    $this->knockoutUseAuto ? null : $this->knockoutManualPairs
                );
            } catch (ValidationException $e) {
                $knockoutPreview = [];
            }
        }

        return view('livewire.pages.local-tournament-manage', [
            'pendingRequests' => $pendingRequests,
            'approvedTeams' => $approvedTeams,
            'groups' => $groups,
            'fixtures' => $fixtures,
            'groupsLocked' => $fixtureService->fixtures($this->tournament)->isNotEmpty(),
            'myTeams' => $myTeams,
            'inviteUrl' => $inviteUrl,
            'slotsLeft' => $this->tournament->slotsLeft(),
            'standingsTabs' => $standingsTabs,
            'standingsForm' => $nrrService->formMap($this->tournament),
            'standingsSummary' => $nrrService->standingsSummary($this->tournament),
            'standingsWarnings' => $nrrService->standingsWarnings($this->tournament),
            'tiebreakerLabels' => LocalCricketNrrService::TIEBREAKER_LABELS,
            'knockoutSummary' => $knockoutService->summary($this->tournament),
            'knockoutBracket' => $knockoutService->bracketForDisplay($this->tournament),
            'knockoutQualified' => $knockoutService->qualifiedTeams($this->tournament),
            'knockoutPreview' => $knockoutPreview,
        ]);
    }
}
