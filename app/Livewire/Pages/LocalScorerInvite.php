<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalScorerInvite extends Component
{
    public LocalMatch $match;
    public string $pin = '';

    public function mount(string $token): void
    {
        $this->match = LocalMatch::with(['teamA', 'teamB', 'scorers'])
            ->where('scorer_invite_token', $token)
            ->firstOrFail();

        if ($this->match->scorers->contains('user_id', Auth::id())) {
            $this->redirect(route('local-cricket.matches.score', $this->match->id), navigate: false);
        }
    }

    public function verifyPin(): void
    {
        $this->pin = trim($this->pin);

        $this->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        $fresh = LocalMatch::find($this->match->id);
        $expectedPin = $fresh ? (string) ($fresh->scorer_invite_pin ?? '') : '';
        $token = $fresh ? (string) ($fresh->scorer_invite_token ?? '') : '';

        if ($expectedPin === '' || ! hash_equals($expectedPin, (string) $this->pin)) {
            $this->addError('pin', 'Invalid 4-digit secret PIN. Ask the organiser for the latest PIN.');
            return;
        }

        $this->match = LocalMatch::with(['teamA', 'teamB', 'scorers'])
            ->where('scorer_invite_token', $token)
            ->firstOrFail();

        if ($this->match->isScorerPinExpired()) {
            $this->addError('pin', 'This scorer link has expired. Ask match admin to regenerate PIN.');
            return;
        }

        $userId = Auth::id();
        $existing = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', $userId)
            ->first();

        if (! $existing) {
            $count = LocalMatchScorer::where('local_match_id', $this->match->id)->count();
            if ($count >= 2) {
                $this->addError('pin', 'Maximum 2 scorers are already assigned to this match.');
                return;
            }

            LocalMatchScorer::create([
                'local_match_id' => $this->match->id,
                'user_id' => $userId,
                'scorer_role' => $count === 0 ? LocalMatchScorer::ROLE_PRIMARY : LocalMatchScorer::ROLE_BACKUP,
                'is_active' => $count === 0,
                'last_seen_at' => now(),
            ]);

            if (! $this->match->scorer_id) {
                $this->match->update(['scorer_id' => $userId]);
            }
        } elseif (! $existing->is_active && ! LocalMatchScorer::where('local_match_id', $this->match->id)->where('is_active', true)->exists()) {
            $existing->update(['is_active' => true, 'last_seen_at' => now()]);
        }

        $this->redirect(route('local-cricket.matches.score', $this->match->id), navigate: false);
    }

    public function render()
    {
        return view('livewire.pages.local-scorer-invite');
    }
}
