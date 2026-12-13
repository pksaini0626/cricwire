<?php

namespace App\Livewire\Pages;

use App\Enums\LocalMatchType;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalMatchShow extends Component
{
    public LocalMatch $match;
    public ?int $man_of_match_user_id = null;
    public string $edit_note = '';
    public string $unlock_reason = '';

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
            'lastEditedBy',
            'edits.editor',
        ])->findOrFail($id);

        $this->man_of_match_user_id = $this->match->man_of_match_user_id;
    }

    public function getIsOrganizerOrScorerProperty(): bool
    {
        if (!auth()->check()) {
            return false;
        }
        $uid = (int) auth()->id();
        if ($uid === (int) $this->match->organizer_id) {
            return true;
        }
        return $this->match->scorers->pluck('user_id')->contains($uid);
    }

    public function getCanEditScorecardProperty(): bool
    {
        if (!$this->isOrganizerOrScorer) {
            return false;
        }
        if ($this->match->is_edit_unlocked) {
            return true;
        }
        if ($this->match->status !== 'completed' || !$this->match->ended_at) {
            return true;
        }
        return $this->match->ended_at->gt(now()->subHours(24));
    }

    public function saveManOfMatch(): void
    {
        abort_unless($this->canEditScorecard, 403);

        $this->match->update([
            'man_of_match_user_id' => $this->man_of_match_user_id ?: null,
            'last_edited_by_user_id' => auth()->id(),
            'last_edited_at' => now(),
        ]);

        LocalMatchEdit::create([
            'local_match_id' => $this->match->id,
            'edited_by_user_id' => auth()->id(),
            'edit_note' => 'Updated Man of the Match',
            'created_at' => now(),
        ]);

        $this->match->refresh();
        $this->match->load(['manOfMatch', 'lastEditedBy', 'edits.editor']);
    }

    public function savePostMatchCorrection(): void
    {
        abort_unless($this->canEditScorecard, 403);

        $this->validate([
            'edit_note' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        LocalMatchEdit::create([
            'local_match_id' => $this->match->id,
            'edited_by_user_id' => auth()->id(),
            'edit_note' => trim($this->edit_note),
            'created_at' => now(),
        ]);

        $this->match->update([
            'last_edited_by_user_id' => auth()->id(),
            'last_edited_at' => now(),
        ]);

        $this->edit_note = '';
        $this->match->refresh();
        $this->match->load(['lastEditedBy', 'edits.editor']);
        session()->flash('success', 'Correction logged.');
    }

    public function unlockEditing(): void
    {
        abort_unless(auth()->check() && (int) auth()->id() === (int) $this->match->organizer_id, 403);

        $this->validate([
            'unlock_reason' => ['required', 'string', 'min:3', 'max:300'],
        ]);

        $this->match->update([
            'is_edit_unlocked' => true,
            'unlock_reason' => trim($this->unlock_reason),
        ]);

        $this->unlock_reason = '';
        $this->match->refresh();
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
