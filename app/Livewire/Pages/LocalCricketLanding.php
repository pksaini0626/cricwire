<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Cricket Live — 100% Free Scoring & Tournaments | CricWire')]
class LocalCricketLanding extends Component
{
    public function render()
    {
        $teamsCount = LocalTeam::count();
        $organisersCount = LocalUserRole::where('role', 'organizer')->distinct('user_id')->count('user_id');

        $memberUserIds = LocalTeamMember::whereNotNull('user_id')->pluck('user_id');
        $captainUserIds = User::whereNotNull('captain_username')->where('captain_username', '!=', '')->pluck('id');
        $playersCount = $memberUserIds->merge($captainUserIds)->unique()->count();

        $tournamentCities = LocalTournament::whereNotNull('city')->where('city', '!=', '')->pluck('city');
        $userCities = User::whereNotNull('city')->where('city', '!=', '')->pluck('city');
        $citiesCount = $tournamentCities->merge($userCities)->map(fn ($c) => strtolower(trim($c)))->unique()->count();

        return view('livewire.pages.local-cricket-landing', [
            'teamsCount' => $teamsCount,
            'organisersCount' => $organisersCount,
            'playersCount' => $playersCount,
            'citiesCount' => $citiesCount,
        ]);
    }
}
