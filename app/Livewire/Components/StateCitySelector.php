<?php

namespace App\Livewire\Components;

use App\Models\City;
use App\Models\State;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StateCitySelector extends Component
{
    public ?int $stateId = null;
    public ?int $cityId = null;
    public string $citySearch = '';
    public bool $required = true;
    public string $stateLabel = 'State';
    public string $cityLabel = 'City / District';

    public function mount(?int $stateId = null, ?int $cityId = null, bool $required = true): void
    {
        $this->stateId = $stateId;
        $this->cityId = $cityId;
        $this->required = $required;
    }

    public function updatedStateId($value): void
    {
        $this->stateId = $value ? (int) $value : null;
        $this->cityId = null;
        $this->citySearch = '';

        $stateName = $this->stateId
            ? optional($this->states->firstWhere('id', $this->stateId))->name
            : null;

        $this->dispatch(
            'location-updated',
            stateId: $this->stateId,
            cityId: null,
            stateName: $stateName,
            cityName: null
        );
    }

    public function selectCity(int $cityId): void
    {
        $city = $this->cities->firstWhere('id', $cityId);
        if (!$city) {
            return;
        }

        $this->cityId = $city->id;
        $this->citySearch = '';

        $stateName = $this->stateId
            ? optional($this->states->firstWhere('id', $this->stateId))->name
            : null;

        $this->dispatch(
            'location-updated',
            stateId: $this->stateId,
            cityId: $this->cityId,
            stateName: $stateName,
            cityName: $city->name
        );
    }

    public function clearCity(): void
    {
        $this->cityId = null;
        $this->citySearch = '';

        $stateName = $this->stateId
            ? optional($this->states->firstWhere('id', $this->stateId))->name
            : null;

        $this->dispatch(
            'location-updated',
            stateId: $this->stateId,
            cityId: null,
            stateName: $stateName,
            cityName: null
        );
    }

    #[Computed]
    public function states(): Collection
    {
        return State::cachedAll();
    }

    #[Computed]
    public function cities(): Collection
    {
        if (!$this->stateId) {
            return collect();
        }

        return City::cachedForState($this->stateId);
    }

    #[Computed]
    public function filteredCities(): Collection
    {
        $search = mb_strtolower(trim($this->citySearch));
        if ($search === '') {
            return $this->cities;
        }

        return $this->cities->filter(function ($city) use ($search) {
            return str_contains(mb_strtolower($city->name), $search);
        })->values();
    }

    #[Computed]
    public function selectedCityName(): ?string
    {
        if (!$this->cityId) {
            return null;
        }

        return optional($this->cities->firstWhere('id', $this->cityId))->name;
    }

    public function render()
    {
        return view('livewire.components.state-city-selector');
    }
}
