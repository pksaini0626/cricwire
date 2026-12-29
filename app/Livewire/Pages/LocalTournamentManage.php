<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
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
        $team = LocalTeam::findOrFail($this->organiserTeamId);
        try {
            app(LocalTournamentJoinService::class)->addOrganiserTeam($this->tournament, $team, auth()->user());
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

    private function refreshData(): void
    {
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

        return view('livewire.pages.local-tournament-manage', [
            'pendingRequests' => $pendingRequests,
            'approvedTeams' => $approvedTeams,
            'myTeams' => $myTeams,
            'inviteUrl' => $inviteUrl,
            'slotsLeft' => $this->tournament->slotsLeft(),
        ]);
    }
}
