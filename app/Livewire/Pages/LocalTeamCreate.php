<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalUserRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Create Local Team | Cricwire')]
class LocalTeamCreate extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $city = '';
    public string $state = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $coachName = '';
    public $logo = null;
    public bool $assignSelfAsCaptain = false;

    public ?string $tournamentSlug = null;

    public function mount(): void
    {
        $this->tournamentSlug = request()->query('tournament');
    }

    #[On('location-updated')]
    public function onLocationUpdated(?int $stateId, ?int $cityId, ?string $stateName, ?string $cityName): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->state = $stateName ?? '';
        $this->city = $cityName ?? '';
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'stateId' => ['nullable', 'integer', 'exists:states,id'],
            'cityId' => ['nullable', 'integer', 'exists:cities,id'],
            'coachName' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'max:100'], // max 100 KB
            'assignSelfAsCaptain' => ['boolean'],
        ];
    }

    public function createTeam(): mixed
    {
        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            return null;
        }

        $this->validate();

        $team = DB::transaction(function () use ($user) {
            // Automatically grant 'creator' role when a registered user creates a team
            LocalUserRole::firstOrCreate([
                'user_id' => $user->id,
                'role' => 'creator',
            ]);

            $baseSlug = Str::slug($this->name) ?: 'team';
            $slug = $baseSlug;
            $counter = 1;
            while (LocalTeam::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $logoPath = null;
            if ($this->logo) {
                $logoPath = $this->logo->store('local-teams/logos', 'public');
            }

            $team = LocalTeam::create([
                'name' => trim($this->name),
                'slug' => $slug,
                'team_token' => Str::random(24),
                'city' => trim($this->city) !== '' ? trim($this->city) : null,
                'state' => trim($this->state) !== '' ? trim($this->state) : null,
                'state_id' => $this->stateId,
                'city_id' => $this->cityId,
                'logo_path' => $logoPath,
                'captain_user_id' => $this->assignSelfAsCaptain ? $user->id : null,
                'vice_captain_user_id' => null,
                'coach_name' => trim($this->coachName) !== '' ? trim($this->coachName) : null,
                'admin_user_id' => $user->id,
                'created_by_user_id' => $user->id,
                'created_by' => $user->id,
                'matches_played' => 0,
                'matches_won' => 0,
                'matches_lost' => 0,
            ]);

            LocalTeamMember::create([
                'local_team_id' => $team->id,
                'user_id' => $user->id,
                'player_name' => $user->name,
                'is_verified' => true,
                'role_in_team' => $this->assignSelfAsCaptain ? 'captain' : 'player',
                'is_admin' => true,
                'status' => 'active',
            ]);

            return $team;
        });

        session()->flash(
            'success',
            $this->assignSelfAsCaptain
                ? 'Team created! You are the Team Admin & Captain.'
                : 'Team created! You are the Team Admin. You can assign a Captain from the squad.'
        );

        if ($this->tournamentSlug) {
            return $this->redirectRoute('local-cricket.tournaments.show', [
                'slug' => $this->tournamentSlug,
                'enter_team' => $team->id,
            ], navigate: true);
        }

        return $this->redirectRoute('local-cricket.teams.show', ['slug' => $team->slug], navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.local-team-create');
    }
}
