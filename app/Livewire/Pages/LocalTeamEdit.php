<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Edit Local Team | Cricwire')]
class LocalTeamEdit extends Component
{
    use WithFileUploads;

    public LocalTeam $team;

    public string $name = '';
    public string $shortName = '';
    public string $city = '';
    public string $state = '';
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $coachName = '';
    public $logo = null;
    public $banner = null;

    public function mount(string $slug): void
    {
        $this->team = LocalTeam::where('slug', $slug)->firstOrFail();

        if (! $this->isCreator()) {
            abort(403, 'Only the team creator can edit this team.');
        }

        $this->name = (string) $this->team->name;
        $this->shortName = (string) ($this->team->short_name ?? '');
        $this->city = (string) ($this->team->city ?? '');
        $this->state = (string) ($this->team->state ?? '');
        $this->stateId = $this->team->state_id ? (int) $this->team->state_id : null;
        $this->cityId = $this->team->city_id ? (int) $this->team->city_id : null;
        $this->coachName = (string) ($this->team->coach_name ?? '');
    }

    private function isCreator(): bool
    {
        $userId = (int) Auth::id();

        return $userId > 0 && (
            (int) $this->team->created_by === $userId
            || (int) $this->team->created_by_user_id === $userId
        );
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
            'shortName' => ['required', 'string', 'alpha', 'max:4'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'stateId' => ['nullable', 'integer', 'exists:states,id'],
            'cityId' => ['nullable', 'integer', 'exists:cities,id'],
            'coachName' => ['nullable', 'string', 'max:120'],
            'logo' => ['nullable', 'image', 'max:100'], // max 100 KB
            'banner' => ['nullable', 'image', 'max:1024'], // max 1 MB
        ];
    }

    public function updateTeam(): mixed
    {
        if (! $this->isCreator()) {
            abort(403, 'Only the team creator can edit this team.');
        }

        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            return null;
        }

        $this->validate();

        $logoPath = $this->team->logo_path;
        if ($this->logo) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $this->logo->store('local-teams/logos', 'public');
        }

        $bannerPath = $this->team->banner_path;
        if ($this->banner) {
            if ($bannerPath && Storage::disk('public')->exists($bannerPath)) {
                Storage::disk('public')->delete($bannerPath);
            }
            $bannerPath = $this->banner->store('local-teams/banners', 'public');
        }

        $this->team->update([
            'name' => trim($this->name),
            'short_name' => strtoupper(trim($this->shortName)),
            'city' => trim($this->city) !== '' ? trim($this->city) : null,
            'state' => trim($this->state) !== '' ? trim($this->state) : null,
            'state_id' => $this->stateId,
            'city_id' => $this->cityId,
            'coach_name' => trim($this->coachName) !== '' ? trim($this->coachName) : null,
            'logo_path' => $logoPath,
            'banner_path' => $bannerPath,
        ]);

        session()->flash('success', 'Team details updated successfully.');

        return $this->redirectRoute('local-cricket.teams.show', ['slug' => $this->team->slug], navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.local-team-edit');
    }
}
