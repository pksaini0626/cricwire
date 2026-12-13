<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Teams | Cricwire')]
class LocalTeamIndex extends Component
{
    public string $search = '';

    public function render()
    {
        $userId = Auth::id();

        $myTeams = LocalTeam::with(['captain', 'viceCaptain'])
            ->withCount(['members as active_members_count' => fn ($q) => $q->where('status', 'active')])
            ->where(function ($q) use ($userId) {
                $q->where('captain_user_id', $userId)
                    ->orWhere('vice_captain_user_id', $userId)
                    ->orWhere('created_by_user_id', $userId)
                    ->orWhere('created_by', $userId)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $userId)->where('status', 'active'));
            })
            ->latest()
            ->get();

        $allTeamsQuery = LocalTeam::with(['captain'])
            ->withCount(['members as active_members_count' => fn ($q) => $q->where('status', 'active')]);

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $allTeamsQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('state', 'like', $term);
            });
        }

        $allTeams = $allTeamsQuery->latest()->limit(30)->get();

        return view('livewire.pages.local-team-index', [
            'myTeams' => $myTeams,
            'allTeams' => $allTeams,
        ]);
    }
}
