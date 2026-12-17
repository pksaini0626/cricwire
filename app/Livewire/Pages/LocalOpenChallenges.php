<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\State;
use App\Models\TeamChallenge;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Open Challenges | CricWire Local Cricket')]
class LocalOpenChallenges extends Component
{
    public ?int $stateId = null;
    public ?int $cityId = null;
    public ?string $stateName = null;
    public ?string $cityName = null;
    public int $perPage = 12;

    public function mount(): void
    {
        $user = Auth::user();
        if (!empty($user->state)) {
            $state = State::where('name', $user->state)->first();
            if ($state) {
                $this->stateId = $state->id;
                $this->stateName = $state->name;
                if (!empty($user->city)) {
                    $city = City::where('state_id', $state->id)->where('name', $user->city)->first();
                    if ($city) {
                        $this->cityId = $city->id;
                        $this->cityName = $city->name;
                    }
                }
            }
        }
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->stateName = $stateName;
        $this->cityName = $cityName;
    }

    public function loadMore(): void
    {
        $this->perPage += 12;
    }

    public function render()
    {
        $query = TeamChallenge::query()
            ->with(['challengerTeam'])
            ->where('mode', TeamChallenge::MODE_OPEN)
            ->where('status', TeamChallenge::STATUS_OPEN)
            ->when($this->cityName, fn ($q) => $q->where('target_district', $this->cityName))
            ->when(!$this->cityName && $this->stateName, fn ($q) => $q->where('target_state', $this->stateName))
            ->orderBy('match_date');

        $total = $query->count();
        $challenges = $query->take($this->perPage)->get();

        return view('livewire.pages.local-open-challenges', [
            'challenges' => $challenges,
            'hasMore' => $total > $this->perPage,
        ]);
    }
}
