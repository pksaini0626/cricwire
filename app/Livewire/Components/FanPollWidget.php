<?php

namespace App\Livewire\Components;

use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Livewire\Component;

class FanPollWidget extends Component
{
    public string $variant = 'slider'; // 'slider' | 'sidebar'
    public int $limit = 3;
    public ?int $matchId = null;
    public array $votedPolls = [];

    public function mount(string $variant = 'slider', int $limit = 3, ?int $matchId = null): void
    {
        $this->variant = $variant;
        $this->limit = $limit;
        $this->matchId = $matchId;

        $ip = Request::ip();
        $userId = auth()->id();

        $this->votedPolls = PollVote::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId), fn ($q) => $q->where('ip_address', $ip))
            ->pluck('selected_option', 'poll_id')
            ->map(fn ($opt) => match (strtoupper((string) $opt)) {
                'A' => 'option_a',
                'B' => 'option_b',
                'C' => 'option_c',
                default => $opt,
            })
            ->toArray();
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
            Log::warning('Widget poll vote failed', [
                'poll_id' => $pollId,
                'option' => $option,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $query = Poll::activeValid()->latest();

        if ($this->matchId) {
            $matchPolls = (clone $query)->where('match_id', $this->matchId)->take($this->limit)->get();
            $polls = $matchPolls->isNotEmpty()
                ? $matchPolls
                : $query->take($this->limit)->get();
        } else {
            $polls = $query->take($this->limit)->get();
        }

        return view('livewire.components.fan-poll-widget', [
            'polls' => $polls,
        ]);
    }
}
