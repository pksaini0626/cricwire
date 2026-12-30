<?php

namespace App\Livewire\Pages;

use App\Models\LocalOrganizerProfile;
use App\Models\LocalTournament;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalOrganizerShow extends Component
{
    public string $username = '';

    public function mount(string $username): void
    {
        $this->username = $username;
    }

    public function render()
    {
        $profile = LocalOrganizerProfile::with(['state', 'city', 'user'])
            ->where('username', $this->username)
            ->where('is_active', true)
            ->firstOrFail();

        $tournaments = LocalTournament::where('organizer_id', $profile->user_id)
            ->where('status', '!=', 'draft')
            ->latest()
            ->get();

        $upcoming = $tournaments->where('status', 'upcoming')->values();
        $completed = $tournaments->where('status', 'completed')->values();
        $total = $tournaments->count();

        return view('livewire.pages.local-organizer-show', [
            'profile' => $profile,
            'tournaments' => $tournaments,
            'upcomingTournaments' => $upcoming,
            'completedTournaments' => $completed,
            'totalTournaments' => $total,
            'isOwner' => auth()->id() === $profile->user_id,
        ]);
    }
}
