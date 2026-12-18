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
        $this->validate([
            'pin' => ['required', 'digits:4'],
        ]);

        if (! $this->match->scorer_invite_pin || ! hash_equals((string) $this->match->scorer_invite_pin, $this->pin)) {
            $this->addError('pin', 'Invalid 4-digit secret PIN.');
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
        }

        $this->redirect(route('local-cricket.matches.score', $this->match->id), navigate: false);
    }

    public function render()
    {
        return view('livewire.pages.local-scorer-invite');
    }
}
