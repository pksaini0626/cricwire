<?php

namespace App\Livewire\Pages;

use App\Models\LocalTournament;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LocalTournamentIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $ball_type = '';
    public string $district = '';
    public bool $open_only = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingBallType(): void
    {
        $this->resetPage();
    }

    public function updatingDistrict(): void
    {
        $this->resetPage();
    }

    public function updatingOpenOnly(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $tournaments = LocalTournament::query()
            ->with('teams')
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->where(function ($q) {
                $q->whereNull('join_mode')
                    ->orWhere('join_mode', '!=', 'invite_only');
            })
            ->when($this->search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$this->search}%")->orWhere('ground_city', 'like', "%{$this->search}%")))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->ball_type !== '', fn ($q) => $q->where('ball_type', $this->ball_type))
            ->when($this->district !== '', fn ($q) => $q->where('city', 'like', "%{$this->district}%"))
            ->when($this->open_only, function ($q) {
                $q->whereNull('registration_closed_at')
                    ->where(function ($sub) {
                        $sub->whereNull('entry_deadline')
                            ->orWhere('entry_deadline', '>=', now());
                    });
            })
            ->orderByRaw('CASE WHEN entry_deadline IS NOT NULL AND entry_deadline >= ? AND registration_closed_at IS NULL THEN 0 ELSE 1 END', [now()])
            ->orderByRaw('CASE WHEN entry_deadline IS NOT NULL THEN entry_deadline ELSE start_date END ASC')
            ->paginate(12);

        return view('livewire.pages.local-tournament-index', [
            'tournaments' => $tournaments,
            'categories' => LocalTournament::CATEGORIES,
            'ballTypes' => LocalTournament::BALL_TYPES,
        ]);
    }
}
