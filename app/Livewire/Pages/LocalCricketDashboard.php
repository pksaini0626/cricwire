<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Cricket Dashboard | Cricwire')]
class LocalCricketDashboard extends Component
{
    /** @var array<int, string> */
    public array $selectedRoles = [];

    public bool $showRoleSelector = false;
    public string $challengeTab = 'received';

    public function setChallengeTab(string $tab): void
    {
        if (in_array($tab, ['received', 'sent', 'upcoming'], true)) {
            $this->challengeTab = $tab;
        }
    }

    public function mount(): void
    {
        $user = Auth::user();
        $this->selectedRoles = $user->roles()->pluck('role')->all();
        $this->showRoleSelector = empty($this->selectedRoles);
    }

    public function toggleRole(string $role): void
    {
        if (auth()->user()?->isLocalBlocked()) {
            session()->flash('error', auth()->user()->localBlockedMessage());
            return;
        }
        if (!in_array($role, LocalUserRole::ALLOWED_ROLES, true)) {
            return;
        }

        if (in_array($role, $this->selectedRoles, true)) {
            $this->selectedRoles = array_values(array_diff($this->selectedRoles, [$role]));
        } else {
            $this->selectedRoles[] = $role;
        }
    }

    public function saveRoles(): void
    {
        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            return;
        }
        $validRoles = array_values(array_intersect($this->selectedRoles, LocalUserRole::ALLOWED_ROLES));

        $user->roles()->whereNotIn('role', $validRoles)->delete();

        foreach ($validRoles as $role) {
            LocalUserRole::firstOrCreate([
                'user_id' => $user->id,
                'role' => $role,
            ]);
        }

        $this->selectedRoles = $validRoles;
        $this->showRoleSelector = empty($validRoles);

        session()->flash('local_role_saved', 'Your Local Cricket roles have been updated.');
    }

    public function render()
    {
        $user = Auth::user();
        $user->load('roles');

        $isCreator = $user->hasRole(LocalUserRole::ROLE_CREATOR);
        $isOrganizer = $user->hasRole(LocalUserRole::ROLE_ORGANIZER);
        $isScorer = $user->hasRole(LocalUserRole::ROLE_SCORER);

        $myTeams = $isCreator
            ? LocalTeam::where('created_by', $user->id)->latest()->get()
            : collect();

        $myTournaments = $isOrganizer
            ? LocalTournament::where('organizer_id', $user->id)->latest()->get()
            : collect();

        $myMatches = $isOrganizer
            ? LocalMatch::where('organizer_id', $user->id)->latest()->get()
            : collect();

        $myScoringMatches = $isScorer
            ? LocalMatch::whereHas('scorers', fn ($q) => $q->where('user_id', $user->id))
                ->with(['scorers' => fn ($q) => $q->where('user_id', $user->id)])
                ->latest()
                ->get()
            : collect();

        $userTeamIds = LocalTeam::query()
            ->where(function ($q) use ($user) {
                $q->where('created_by_user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('captain_user_id', $user->id)
                    ->orWhere('vice_captain_user_id', $user->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
            })
            ->pluck('id')
            ->all();

        $receivedChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->whereIn('opponent_team_id', $userTeamIds)
            ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED])
            ->latest()
            ->take(10)
            ->get();

        $sentChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->where(function ($q) use ($userTeamIds, $user) {
                $q->whereIn('challenger_team_id', $userTeamIds)
                    ->orWhere('created_by_user_id', $user->id);
            })
            ->whereIn('status', [
                TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL,
                TeamChallenge::STATUS_PENDING,
                TeamChallenge::STATUS_COUNTERED,
                TeamChallenge::STATUS_OPEN,
            ])
            ->latest()
            ->take(10)
            ->get();

        $upcomingChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->where('status', TeamChallenge::STATUS_ACCEPTED)
            ->where(function ($q) use ($userTeamIds) {
                $q->whereIn('challenger_team_id', $userTeamIds)
                    ->orWhereIn('opponent_team_id', $userTeamIds);
            })
            ->orderBy('match_date')
            ->take(10)
            ->get();

        $openChallengesNearYou = TeamChallenge::query()
            ->with(['challengerTeam'])
            ->where('mode', TeamChallenge::MODE_OPEN)
            ->where('status', TeamChallenge::STATUS_OPEN)
            ->when(!empty($user->city), fn ($q) => $q->where('target_district', $user->city))
            ->when(!empty($userTeamIds), fn ($q) => $q->whereNotIn('challenger_team_id', $userTeamIds))
            ->latest()
            ->take(4)
            ->get();

        $actionBadgeCount = empty($userTeamIds) ? 0 : (
            TeamChallenge::query()
                ->whereIn('challenger_team_id', $userTeamIds)
                ->where('status', TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL)
                ->count()
            + $receivedChallenges->count()
            + TeamChallengeResponse::query()
                ->whereHas('challenge', fn ($q) => $q->whereIn('challenger_team_id', $userTeamIds)->where('status', TeamChallenge::STATUS_OPEN))
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->count()
        );

        return view('livewire.pages.local-cricket-dashboard', [
            'user' => $user,
            'isCreator' => $isCreator,
            'isOrganizer' => $isOrganizer,
            'isScorer' => $isScorer,
            'myTeams' => $myTeams,
            'myTournaments' => $myTournaments,
            'myMatches' => $myMatches,
            'myScoringMatches' => $myScoringMatches,
            'receivedChallenges' => $receivedChallenges,
            'sentChallenges' => $sentChallenges,
            'upcomingChallenges' => $upcomingChallenges,
            'openChallengesNearYou' => $openChallengesNearYou,
            'actionBadgeCount' => $actionBadgeCount,
        ]);
    }
}
