<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\LocalMatch;
use App\Models\State;
use App\Services\LocalCricketLocationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LocalMatchIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $state = '';

    #[Url]
    public string $district = '';

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $search = '';

    public string $locationSource = 'all_india';
    public ?string $ipDistrict = null;
    public ?string $ipState = null;

    public function mount(LocalCricketLocationService $locationService): void
    {
        $resolved = $locationService->resolve(request(), Auth::user());
        $this->locationSource = $resolved['source'] ?? 'all_india';

        // Keep IP-detected location for the "Matches Near Me" carousel
        $ipLoc = $locationService->detectFromIp(request()->ip());
        $this->ipDistrict = $ipLoc['district'] ?? ($resolved['district'] ?? null);
        $this->ipState = $ipLoc['state'] ?? ($resolved['state'] ?? null);

        // Pre-fill state & district only when not explicitly passed in query string
        if (! request()->has('state') && $this->state === '' && ! empty($resolved['state'])) {
            $this->state = (string) $resolved['state'];
        }
        if (! request()->has('district') && $this->district === '' && ! empty($resolved['district'])) {
            $this->district = (string) $resolved['district'];
        }
    }

    public function updatingState(): void
    {
        $this->district = '';
        $this->resetPage();
    }

    public function updatingDistrict(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['all', 'live', 'upcoming', 'completed'], true) ? $status : 'all';
        $this->resetPage();
    }

    public function showAllIndia(): void
    {
        $this->state = '';
        $this->district = '';
        $this->resetPage();
    }

    #[Computed]
    public function states(): Collection
    {
        return State::cachedAll();
    }

    #[Computed]
    public function districts(): Collection
    {
        if ($this->state === '') {
            return collect();
        }
        $stateModel = $this->states->firstWhere('name', $this->state);
        return $stateModel ? City::cachedForState($stateModel->id) : collect();
    }

    public function render()
    {
        $baseRelations = ['teamA', 'teamB', 'tournament', 'innings', 'winnerTeam'];

        // 1. District / filtered matches query
        $query = LocalMatch::query()
            ->with($baseRelations)
            ->whereNotIn('status', [LocalMatch::STATUS_CANCELLED, LocalMatch::STATUS_EXPIRED]);

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('ground_name', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhere('ground_city', 'like', $term)
                    ->orWhereHas('teamA', fn ($tq) => $tq->where('name', 'like', $term))
                    ->orWhereHas('teamB', fn ($tq) => $tq->where('name', 'like', $term));
            });
        }

        if ($this->state !== '') {
            $stateLower = mb_strtolower(trim($this->state));
            $query->whereRaw("LOWER(COALESCE(state, '')) = ?", [$stateLower]);
        }

        if ($this->district !== '') {
            $distLower = mb_strtolower(trim($this->district));
            $query->where(function ($q) use ($distLower) {
                $q->whereRaw("LOWER(COALESCE(city, '')) = ?", [$distLower])
                    ->orWhereRaw("LOWER(COALESCE(ground_city, '')) = ?", [$distLower]);
            });
        }

        if ($this->status === 'live') {
            $query->whereIn('status', [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_INTERRUPTED]);
        } elseif ($this->status === 'upcoming') {
            $query->whereIn('status', [LocalMatch::STATUS_SCHEDULED, LocalMatch::STATUS_VENUE_PENDING, 'upcoming']);
        } elseif ($this->status === 'completed') {
            $query->whereIn('status', [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_WALKOVER]);
        }

        // Order: Live first, then upcoming, then completed/recent
        $matches = $query
            ->orderByRaw("CASE
                WHEN status IN ('live', 'innings_break', 'interrupted') THEN 0
                WHEN status IN ('scheduled', 'venue_pending', 'upcoming') THEN 1
                ELSE 2
            END")
            ->orderByDesc('updated_at')
            ->paginate(12);

        // 2. "Matches Near Me" Carousel — uses IP / resolved state & nearest districts
        $nearState = $this->ipState ?: ($this->state ?: null);
        $nearDistrict = $this->ipDistrict ?: ($this->district ?: null);

        $nearbyQuery = LocalMatch::query()
            ->with($baseRelations)
            ->whereNotIn('status', [LocalMatch::STATUS_CANCELLED, LocalMatch::STATUS_EXPIRED]);

        if ($nearState) {
            $nearStateLower = mb_strtolower(trim($nearState));
            $nearbyQuery->whereRaw("LOWER(COALESCE(state, '')) = ?", [$nearStateLower]);
        }

        if ($nearDistrict) {
            $nearDistLower = mb_strtolower(trim($nearDistrict));
            // Prefer nearest OTHER districts in the same state so the carousel adds discovery value
            $nearbyQuery->orderByRaw("CASE
                WHEN LOWER(COALESCE(city, '')) = ? OR LOWER(COALESCE(ground_city, '')) = ? THEN 0
                ELSE 1
            END", [$nearDistLower, $nearDistLower]);
        }

        $nearbyMatches = $nearbyQuery
            ->orderByRaw("CASE
                WHEN status IN ('live', 'innings_break', 'interrupted') THEN 0
                WHEN status IN ('scheduled', 'venue_pending', 'upcoming') THEN 1
                ELSE 2
            END")
            ->orderByDesc('updated_at')
            ->limit(12)
            ->get();

        // Fallback: if state has no matches yet, show latest active local matches across India
        $nearbyFallback = false;
        if ($nearbyMatches->isEmpty() && $nearState !== null) {
            $nearbyFallback = true;
            $nearbyMatches = LocalMatch::query()
                ->with($baseRelations)
                ->whereNotIn('status', [LocalMatch::STATUS_CANCELLED, LocalMatch::STATUS_EXPIRED])
                ->orderByRaw("CASE
                    WHEN status IN ('live', 'innings_break', 'interrupted') THEN 0
                    WHEN status IN ('scheduled', 'venue_pending', 'upcoming') THEN 1
                    ELSE 2
                END")
                ->orderByDesc('updated_at')
                ->limit(12)
                ->get();
        }

        // Convert raw double-quotes safely (SQLite/Postgres compatibility note: already handled above for nearbyQuery)
        $seoData = [
            'title' => 'Local Cricket Matches Near You | CricWire',
            'description' => 'Discover live, upcoming and recent local cricket matches in your district and nearest districts on CricWire.',
            'canonical' => route('local-cricket.matches.index'),
        ];

        return view('livewire.pages.local-match-index', [
            'seoData' => $seoData,
            'matches' => $matches,
            'nearbyMatches' => $nearbyMatches,
            'nearbyFallback' => $nearbyFallback,
            'nearState' => $nearState,
            'nearDistrict' => $nearDistrict,
        ])->title($seoData['title'])->layoutData(['seoData' => $seoData]);
    }
}
