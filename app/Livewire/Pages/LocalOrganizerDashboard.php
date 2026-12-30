<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalOrganizerProfile;
use App\Models\LocalTournament;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Organizer Panel | CricWire Local Cricket')]
class LocalOrganizerDashboard extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $section = 'dashboard';

    public function setSection(string $section): void
    {
        $allowed = ['dashboard', 'matches', 'upcoming', 'live', 'completed'];
        $this->section = in_array($section, $allowed, true) ? $section : 'dashboard';
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();
        $profile = LocalOrganizerProfile::where('user_id', $user->id)->first();

        $baseTournaments = LocalTournament::where('organizer_id', $user->id);
        $tournamentIds = (clone $baseTournaments)->pluck('id');

        $totalTournaments = (clone $baseTournaments)->count();
        $upcomingCount = (clone $baseTournaments)->where('status', 'upcoming')->count();
        $liveCount = (clone $baseTournaments)->whereIn('status', ['live', 'ongoing', 'in_progress'])->count();
        $completedCount = (clone $baseTournaments)->where('status', 'completed')->count();

        $matchesQuery = LocalMatch::with(['teamA', 'teamB', 'tournament'])
            ->where(function ($q) use ($tournamentIds, $user) {
                if ($tournamentIds->isNotEmpty()) {
                    $q->whereIn('tournament_id', $tournamentIds);
                } else {
                    $q->whereRaw('1 = 0');
                }
            })
            ->latest();

        $totalMatches = (clone $matchesQuery)->count();

        $matches = null;
        $tournaments = null;

        if ($this->section === 'matches') {
            $matches = $matchesQuery->paginate(10);
        } elseif ($this->section === 'upcoming') {
            $tournaments = (clone $baseTournaments)->where('status', 'upcoming')->latest()->paginate(10);
        } elseif ($this->section === 'live') {
            $tournaments = (clone $baseTournaments)->whereIn('status', ['live', 'ongoing', 'in_progress'])->latest()->paginate(10);
        } elseif ($this->section === 'completed') {
            $tournaments = (clone $baseTournaments)->where('status', 'completed')->latest()->paginate(10);
        } else {
            $tournaments = (clone $baseTournaments)->latest()->take(5)->get();
            $matches = (clone $matchesQuery)->take(5)->get();
        }

        return view('livewire.pages.local-organizer-dashboard', [
            'profile' => $profile,
            'totalTournaments' => $totalTournaments,
            'upcomingCount' => $upcomingCount,
            'liveCount' => $liveCount,
            'completedCount' => $completedCount,
            'totalMatches' => $totalMatches,
            'tournaments' => $tournaments,
            'matches' => $matches,
        ]);
    }
}
