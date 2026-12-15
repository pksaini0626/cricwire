<?php

namespace App\Livewire\Pages;

use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Support\Facades\Request;
use Livewire\Component;

class PollsPage extends Component
{
    public array $votedPolls = [];

    public function mount(): void
    {
        $ip = Request::ip();
        $userId = auth()->id();

        $existing = PollVote::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->where('ip_address', $ip))
            ->pluck('selected_option', 'poll_id')
            ->map(fn ($opt) => match (strtoupper((string) $opt)) {
                'A' => 'option_a',
                'B' => 'option_b',
                'C' => 'option_c',
                default => $opt,
            })
            ->toArray();

        $this->votedPolls = $existing;
    }

    public function vote(int $pollId, string $option): void
    {
        $poll = Poll::find($pollId);
        if (!$poll || !$poll->is_active || ($poll->expires_at && $poll->expires_at->isPast())) {
            return;
        }

        if (!in_array($option, ['option_a', 'option_b', 'option_c'], true)) {
            return;
        }

        if ($option === 'option_c' && empty($poll->option_c)) {
            return;
        }

        if (isset($this->votedPolls[$pollId])) {
            return;
        }

        $dbOption = match ($option) {
            'option_a' => 'A',
            'option_b' => 'B',
            'option_c' => 'C',
        };

        $voteCol = match ($option) {
            'option_a' => 'votes_a',
            'option_b' => 'votes_b',
            'option_c' => 'votes_c',
        };

        try {
            PollVote::create([
                'poll_id' => $poll->id,
                'user_id' => auth()->id(),
                'ip_address' => Request::ip(),
                'selected_option' => $dbOption,
            ]);
            $poll->increment($voteCol);
            $this->votedPolls[$pollId] = $option;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Poll vote failed', [
                'poll_id' => $pollId,
                'option' => $option,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $polls = Poll::activeValid()
            ->latest()
            ->take(24)
            ->get();

        return view('livewire.pages.polls-page', [
            'polls' => $polls,
        ])->layout('components.layouts.app', [
            'title' => 'Cricket Fan Polls & Match Predictions | Cricwire',
            'description' => 'Vote in live cricket fan polls, predict match winners, and see real-time community sentiment on Cricwire.',
        ]);
    }
}
