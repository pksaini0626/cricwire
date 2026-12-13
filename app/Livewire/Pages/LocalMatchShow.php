<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\LocalMatch;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalMatchShow extends Component
{
    public LocalMatch $match;
    public ?int $man_of_match_user_id = null;

    public function mount(int $id): void
    {
        $this->match = LocalMatch::with([
            'tournament',
            'organizer',
            'teamA.members.user',
            'teamB.members.user',
            'teamACaptain',
            'teamBCaptain',
            'scorers.user',
            'manOfMatch',
        ])->findOrFail($id);

        $this->man_of_match_user_id = $this->match->man_of_match_user_id;
    }

    public function saveManOfMatch(): void
    {
        abort_unless(auth()->check() && (int) auth()->id() === (int) $this->match->organizer_id, 403);

        $this->match->update([
            'man_of_match_user_id' => $this->man_of_match_user_id ?: null,
        ]);

        $this->match->refresh();
        $this->match->load('manOfMatch');
    }

    public function render()
    {
        $typeEnum = LocalMatchType::tryFrom($this->match->match_type);
        $players = collect()
            ->merge($this->match->teamA?->members?->pluck('user') ?? [])
            ->merge($this->match->teamB?->members?->pluck('user') ?? [])
            ->filter()
            ->unique('id');

        return view('livewire.pages.local-match-show', [
            'matchTypeLabel' => $typeEnum?->label() ?? ucfirst($this->match->match_type),
            'players' => $players,
        ]);
    }
}
