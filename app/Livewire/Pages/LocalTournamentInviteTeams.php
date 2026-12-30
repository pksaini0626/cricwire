<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalTournamentTeamInvitation;
use App\Models\State;
use App\Models\UserNotification;
use App\Services\LocalTournamentJoinService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LocalTournamentInviteTeams extends Component
{
    use WithPagination;

    public LocalTournament $tournament;

    public string $search = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $sort = 'name_asc';

    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public function mount(string $slug): void
    {
        $this->tournament = LocalTournament::with(['organizer.organizerProfile', 'teams'])
            ->where('slug', $slug)
            ->firstOrFail();

        abort_unless($this->tournament->canManage(auth()->user()), 403, 'Only the tournament organiser can invite teams.');

        // Pre-select tournament's state and district/city
        $this->stateId = $this->tournament->state_id ?: null;
        $this->cityId = $this->tournament->city_id ?: null;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStateId(): void
    {
        $this->cityId = null;
        $this->resetPage();
    }

    public function updatingCityId(): void
    {
        $this->resetPage();
    }

    public function updatingSort(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->stateId = null;
        $this->cityId = null;
        $this->sort = 'name_asc';
        $this->resetPage();
    }

    protected function organiserContactNumber(): ?string
    {
        $num = trim((string) (auth()->user()?->organizerProfile?->contact_number ?? ''));
        if ($num !== '') {
            return $num;
        }
        $fallback = trim((string) ($this->tournament->organizer_contact_number ?? ''));
        return $fallback !== '' ? $fallback : null;
    }

    public function sendInvite(int $teamId): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;

        $user = auth()->user();
        abort_unless($this->tournament->canManage($user), 403);

        if ($this->tournament->isEntryClosed()) {
            $this->errorMessage = 'Registration band hai. Invite nahi bheja ja sakta.';
            return;
        }

        if ($this->tournament->isSlotsFull()) {
            $this->errorMessage = 'Tournament ke slots full ho chuke hai.';
            return;
        }

        $contactNumber = $this->organiserContactNumber();
        if (!$contactNumber) {
            $this->errorMessage = 'Invite bhejne se pehle apna contact number organiser profile me add karo.';
            return;
        }

        $team = LocalTeam::findOrFail($teamId);

        $alreadyJoined = $this->tournament->teams()
            ->where('local_team_id', $team->id)
            ->where(function ($q) {
                $q->whereNull('local_tournament_teams.status')
                    ->orWhereNotIn('local_tournament_teams.status', ['removed', 'withdrawn', 'rejected']);
            })
            ->exists();

        if ($alreadyJoined) {
            $this->errorMessage = "{$team->name} pehle se is tournament me joined hai.";
            return;
        }

        $existingPending = LocalTournamentTeamInvitation::where('local_tournament_id', $this->tournament->id)
            ->where('local_team_id', $team->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            $this->errorMessage = "{$team->name} ko pehle se pending invite bheja ja chuka hai.";
            return;
        }

        $feeSnapshot = (int) ($this->tournament->entry_fee_amount ?? 0);

        LocalTournamentTeamInvitation::create([
            'local_tournament_id' => $this->tournament->id,
            'local_team_id' => $team->id,
            'invited_by_user_id' => $user->id,
            'entry_fee_snapshot' => $feeSnapshot > 0 ? $feeSnapshot : null,
            'status' => 'pending',
            'active_invite_key' => $this->tournament->id . ':' . $team->id,
        ]);

        // Notify team creator/admin and captain (deduplicated)
        $recipientIds = collect([
            $team->admin_user_id,
            $team->created_by_user_id,
            $team->created_by,
            $team->captain_user_id,
        ])->filter()->map(fn ($id) => (int) $id)->unique()->values();

        $orgName = $user->organizerProfile?->display_name ?? $user->name;
        $feeText = $feeSnapshot > 0 ? "Entry Fee ₹{$feeSnapshot} per team" : 'Entry Fee TBD';
        $slotsLeft = $this->tournament->slotsLeft();
        $slotsText = $slotsLeft !== null ? " · {$slotsLeft} slots left" : '';
        $dateText = $this->tournament->start_date ? ' · ' . $this->tournament->start_date->format('d M Y') : '';
        $groundText = $this->tournament->ground_name ? "Ground: {$this->tournament->ground_name}" : '';

        foreach ($recipientIds as $recipientId) {
            UserNotification::create([
                'user_id' => $recipientId,
                'type' => UserNotification::TYPE_TOURNAMENT_INVITE,
                'title' => "Tournament Invite: {$this->tournament->name}",
                'body' => "{$orgName} invited {$team->name} to {$this->tournament->name} ({$feeText}{$slotsText}{$dateText}). {$groundText} Contact: {$contactNumber}",
                'action_url' => route('local-cricket.teams.index'),
            ]);
        }

        $this->flashMessage = "Invite {$team->name} ko bhej diya gaya hai.";
    }

    public function cancelInvite(int $teamId): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;

        abort_unless($this->tournament->canManage(auth()->user()), 403);

        $invite = LocalTournamentTeamInvitation::where('local_tournament_id', $this->tournament->id)
            ->where('local_team_id', $teamId)
            ->where('status', 'pending')
            ->first();

        if ($invite) {
            $invite->update([
                'status' => 'cancelled',
                'active_invite_key' => null,
                'responded_by_user_id' => auth()->id(),
                'responded_at' => now(),
            ]);
            $this->flashMessage = 'Pending invite cancel kar diya gaya.';
        }
    }

    public function addMyTeam(int $teamId): void
    {
        $this->flashMessage = null;
        $this->errorMessage = null;

        $user = auth()->user();
        abort_unless($this->tournament->canManage($user), 403);

        $team = LocalTeam::findOrFail($teamId);
        if (!$team->isAdmin($user) && !$team->isCaptainUserId($user->id)) {
            $this->errorMessage = 'Sirf apni team ko direct add kar sakte ho. Baki teams ko invite bhejo.';
            return;
        }

        try {
            app(LocalTournamentJoinService::class)->addOrganiserTeam($this->tournament, $team, $user);
            $this->tournament->refresh();
            $this->flashMessage = "{$team->name} added to tournament.";
        } catch (ValidationException $e) {
            $this->errorMessage = collect($e->errors())->flatten()->first();
        }
    }

    public function render()
    {
        $user = auth()->user();
        $states = State::orderBy('name')->get(['id', 'name']);
        $cities = $this->stateId
            ? City::where('state_id', $this->stateId)->orderBy('name')->get(['id', 'name'])
            : collect();

        $matchesCountSub = LocalMatch::selectRaw('COUNT(*)')
            ->whereIn('status', ['live', 'completed'])
            ->where(function ($q) {
                $q->whereColumn('team_a_id', 'local_teams.id')
                    ->orWhereColumn('team_b_id', 'local_teams.id');
            });

        $query = LocalTeam::query()
            ->with(['captain:id,name', 'stateRecord:id,name', 'cityRecord:id,name'])
            ->withCount('members')
            ->addSelect(['played_matches_count' => $matchesCountSub]);

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where('name', 'like', $term);
        }

        if ($this->stateId) {
            $query->where('state_id', $this->stateId);
        }

        if ($this->cityId) {
            $query->where('city_id', $this->cityId);
        }

        match ($this->sort) {
            'most_played' => $query->orderByDesc('played_matches_count')->orderBy('name'),
            'newest' => $query->orderByDesc('created_at'),
            'oldest' => $query->orderBy('created_at'),
            default => $query->orderBy('name'),
        };

        $teams = $query->paginate(12);

        $joinedTeamIds = $this->tournament->teams()
            ->where(function ($q) {
                $q->whereNull('local_tournament_teams.status')
                    ->orWhereNotIn('local_tournament_teams.status', ['removed', 'withdrawn', 'rejected']);
            })
            ->pluck('local_teams.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $latestInvites = LocalTournamentTeamInvitation::where('local_tournament_id', $this->tournament->id)
            ->orderByDesc('id')
            ->get()
            ->groupBy('local_team_id')
            ->map(fn ($group) => $group->first());

        $hasContactNumber = $this->organiserContactNumber() !== null;
        $slotsFull = $this->tournament->isSlotsFull();
        $entryClosed = $this->tournament->isEntryClosed();

        return view('livewire.pages.local-tournament-invite-teams', [
            'teams' => $teams,
            'states' => $states,
            'cities' => $cities,
            'joinedTeamIds' => $joinedTeamIds,
            'latestInvites' => $latestInvites,
            'hasContactNumber' => $hasContactNumber,
            'slotsFull' => $slotsFull,
            'entryClosed' => $entryClosed,
            'approvedCount' => count($joinedTeamIds),
            'slotsLeft' => $this->tournament->slotsLeft(),
            'user' => $user,
        ]);
    }
}
