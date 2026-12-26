<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentJoinRequest;
use App\Services\LocalTournamentJoinService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalMyTournaments extends Component
{
    public string $tab = '';
    public string $search = '';
    public string $statusFilter = '';
    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public array $rejectReasons = [];
    public ?int $withdrawModalTournamentId = null;
    public ?int $withdrawModalTeamId = null;
    public string $withdrawReason = '';

    public function mount(): void
    {
        abort_unless(auth()->check(), 403);

        $requestedTab = (string) request()->query('tab', '');
        if (in_array($requestedTab, ['inbox', 'created', 'joined', 'history'], true)) {
            $this->tab = $requestedTab;
            return;
        }

        // Smart default: Inbox if action count > 0, else Created by Me if organising, else Joined, else History
        $inboxCount = LocalTournamentJoinService::inboxActionCountForUser(auth()->user());
        if ($inboxCount > 0) {
            $this->tab = 'inbox';
            return;
        }

        $hasCreated = LocalTournament::where('organizer_id', auth()->id())
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->exists();
        if ($hasCreated) {
            $this->tab = 'created';
            return;
        }

        $myTeamIds = $this->myTeamIds();
        $hasJoined = !empty($myTeamIds) && LocalTournamentJoinRequest::whereIn('local_team_id', $myTeamIds)
            ->whereIn('status', ['pending', 'accepted'])
            ->exists();
        if ($hasJoined) {
            $this->tab = 'joined';
            return;
        }

        $this->tab = 'inbox';
    }

    public function switchTab(string $tab): void
    {
        if (in_array($tab, ['inbox', 'created', 'joined', 'history'], true)) {
            $this->tab = $tab;
            $this->statusFilter = '';
            $this->errorMessage = null;
        }
    }

    public function approveRequest(int $requestId): void
    {
        $this->errorMessage = null;
        $joinRequest = LocalTournamentJoinRequest::with(['tournament', 'team'])->findOrFail($requestId);

        try {
            app(LocalTournamentJoinService::class)->approveRequest($joinRequest->tournament, $joinRequest, auth()->user());
            $this->flashMessage = "Approved {$joinRequest->team?->name} for {$joinRequest->tournament?->name}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function rejectRequest(int $requestId): void
    {
        $this->errorMessage = null;
        $joinRequest = LocalTournamentJoinRequest::with(['tournament', 'team'])->findOrFail($requestId);
        $reason = trim((string) ($this->rejectReasons[$requestId] ?? ''));

        app(LocalTournamentJoinService::class)->rejectRequest($joinRequest->tournament, $joinRequest, auth()->user(), $reason ?: null);
        $this->flashMessage = "Rejected {$joinRequest->team?->name}.";
        unset($this->rejectReasons[$requestId]);
    }

    public function withdrawPending(int $requestId): void
    {
        $this->errorMessage = null;
        $joinRequest = LocalTournamentJoinRequest::with(['tournament', 'team'])->findOrFail($requestId);

        try {
            app(LocalTournamentJoinService::class)->withdrawPendingRequest($joinRequest->tournament, $joinRequest, auth()->user());
            $this->flashMessage = "Withdrew join request for {$joinRequest->tournament?->name}.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function approveWithdrawal(int $tournamentId, int $teamId): void
    {
        $tournament = LocalTournament::findOrFail($tournamentId);
        $team = LocalTeam::findOrFail($teamId);
        app(LocalTournamentJoinService::class)->approveTeamWithdrawal($tournament, $team, auth()->user());
        $this->flashMessage = "Withdrawal approved for {$team->name}. A slot is now open.";
    }

    public function declineWithdrawal(int $tournamentId, int $teamId): void
    {
        $tournament = LocalTournament::findOrFail($tournamentId);
        $team = LocalTeam::findOrFail($teamId);
        app(LocalTournamentJoinService::class)->declineTeamWithdrawal($tournament, $team, auth()->user());
        $this->flashMessage = "Withdrawal declined for {$team->name}.";
    }

    public function openWithdrawModal(int $tournamentId, int $teamId): void
    {
        $this->withdrawModalTournamentId = $tournamentId;
        $this->withdrawModalTeamId = $teamId;
        $this->withdrawReason = '';
    }

    public function submitTeamWithdrawal(): void
    {
        if (!$this->withdrawModalTournamentId || !$this->withdrawModalTeamId) {
            return;
        }
        $tournament = LocalTournament::findOrFail($this->withdrawModalTournamentId);
        $team = LocalTeam::findOrFail($this->withdrawModalTeamId);

        app(LocalTournamentJoinService::class)->requestTeamWithdrawal(
            $tournament,
            $team,
            auth()->user(),
            $this->withdrawReason ?: 'Team unable to participate'
        );

        $this->withdrawModalTournamentId = null;
        $this->withdrawModalTeamId = null;
        $this->withdrawReason = '';
        $this->flashMessage = "Withdrawal request sent to organiser for {$tournament->name}.";
    }

    private function myTeamIds(): array
    {
        $userId = auth()->id();
        return LocalTeam::where('created_by', $userId)
            ->orWhere('created_by_user_id', $userId)
            ->orWhere('captain_user_id', $userId)
            ->pluck('id')
            ->all();
    }

    public function render()
    {
        $user = auth()->user();
        $userId = (int) $user->id;
        $myTeamIds = $this->myTeamIds();
        $search = trim($this->search);

        $managedIds = LocalTournament::where('organizer_id', $userId)
            ->when(Schema::hasTable('local_tournament_staff'), function ($q) use ($userId) {
                $q->orWhereHas('staff', fn ($sq) => $sq->where('user_id', $userId)->where('role', 'co_organiser'));
            })
            ->pluck('id')
            ->all();

        // Counts
        $inboxPendingRequests = !empty($managedIds)
            ? LocalTournamentJoinRequest::with(['tournament', 'team.members', 'user'])
                ->whereIn('local_tournament_id', $managedIds)
                ->where('status', 'pending')
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->whereHas('tournament', fn ($tq) => $tq->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('team', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest()
                ->get()
            : collect();

        $inboxWithdrawals = (!empty($managedIds) && Schema::hasColumn('local_tournament_teams', 'withdrawal_requested_at'))
            ? DB::table('local_tournament_teams as ltt')
                ->join('local_tournaments as lt', 'lt.id', '=', 'ltt.local_tournament_id')
                ->join('local_teams as tm', 'tm.id', '=', 'ltt.local_team_id')
                ->whereIn('ltt.local_tournament_id', $managedIds)
                ->whereNotNull('ltt.withdrawal_requested_at')
                ->select([
                    'ltt.local_tournament_id',
                    'ltt.local_team_id',
                    'ltt.withdrawal_reason',
                    'ltt.withdrawal_requested_at',
                    'lt.name as tournament_name',
                    'lt.slug as tournament_slug',
                    'tm.name as team_name',
                ])
                ->get()
            : collect();

        $inboxCount = $inboxPendingRequests->count() + $inboxWithdrawals->count();

        $createdTournaments = LocalTournament::with('teams')
            ->withCount(['joinRequests as pending_requests_count' => fn ($q) => $q->where('status', 'pending')])
            ->where('organizer_id', $userId)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->get();

        $joinedRequests = !empty($myTeamIds)
            ? LocalTournamentJoinRequest::with(['tournament.teams', 'tournament.organizer', 'team'])
                ->whereIn('local_team_id', $myTeamIds)
                ->whereIn('status', ['pending', 'accepted'])
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->whereHas('tournament', fn ($tq) => $tq->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('team', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest()
                ->get()
            : collect();

        $historyRequests = !empty($myTeamIds)
            ? LocalTournamentJoinRequest::with(['tournament', 'team'])
                ->whereIn('local_team_id', $myTeamIds)
                ->whereIn('status', ['rejected', 'withdrawn', 'expired'])
                ->when($search !== '', fn ($q) => $q->whereHas('tournament', fn ($tq) => $tq->where('name', 'like', "%{$search}%")))
                ->latest()
                ->get()
            : collect();

        $historyTournaments = LocalTournament::where('organizer_id', $userId)
            ->whereIn('status', ['completed', 'cancelled'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->get();

        return view('livewire.pages.local-my-tournaments', [
            'inboxCount' => $inboxCount,
            'organisingCount' => $createdTournaments->count(),
            'joinedCount' => $joinedRequests->count(),
            'inboxPendingRequests' => $inboxPendingRequests,
            'inboxWithdrawals' => $inboxWithdrawals,
            'createdTournaments' => $createdTournaments,
            'joinedRequests' => $joinedRequests,
            'historyRequests' => $historyRequests,
            'historyTournaments' => $historyTournaments,
            'rejectionReasonChips' => LocalTournamentJoinService::REJECTION_REASONS,
        ]);
    }
}
