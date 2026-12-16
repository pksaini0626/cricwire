<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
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

        return view('livewire.pages.local-cricket-dashboard', [
            'user' => $user,
            'isCreator' => $isCreator,
            'isOrganizer' => $isOrganizer,
            'isScorer' => $isScorer,
            'myTeams' => $myTeams,
            'myTournaments' => $myTournaments,
            'myMatches' => $myMatches,
            'myScoringMatches' => $myScoringMatches,
        ]);
    }
}
