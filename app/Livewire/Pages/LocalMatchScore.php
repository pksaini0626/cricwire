<?php

namespace App\Livewire\Pages;

use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchScorer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Live Match Scoring | Cricwire')]
class LocalMatchScore extends Component
{
    public LocalMatch $match;
    public ?LocalInning $inning = null;

    public string $strikerName = 'Striker';
    public string $nonStrikerName = 'Non-Striker';
    public string $bowlerName = 'Bowler';
    public string $manualCommentary = '';

    // Wicket & Over-end prompts
    public bool $showWicketModal = false;
    public string $wicketType = 'Bowled';
    public string $newBatsmanName = '';
    public bool $showBowlerModal = false;
    public string $nextBowlerName = '';

    public function mount(int $match): void
    {
        $this->match = LocalMatch::with(['teamA', 'teamB', 'scorers.user'])
            ->findOrFail($match);

        $myScorer = $this->match->scorers->firstWhere('user_id', Auth::id());
        if (! $myScorer) {
            abort(403, 'Only assigned match scorers can access this page.');
        }

        if ($myScorer->is_active) {
            $myScorer->update(['last_seen_at' => now()]);
        }

        $this->loadOrCreateInning();
    }

    private function loadOrCreateInning(): void
    {
        $this->inning = LocalInning::firstOrCreate(
            [
                'local_match_id' => $this->match->id,
                'innings_number' => 1,
            ],
            [
                'batting_team_id' => $this->match->team_a_id,
                'bowling_team_id' => $this->match->team_b_id,
                'total_runs' => 0,
                'wickets' => 0,
                'legal_balls' => 0,
                'status' => 'live',
            ]
        );
    }

    public function heartbeat(): void
    {
        $myScorer = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', Auth::id())
            ->first();

        if ($myScorer && $myScorer->is_active) {
            $myScorer->update(['last_seen_at' => now()]);
        }
    }

    public function releaseScoring(): void
    {
        LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', Auth::id())
            ->update(['is_active' => false]);

        session()->flash('success', 'You have released scoring control.');
    }

    public function takeOver(): void
    {
        $active = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('is_active', true)
            ->first();

        if ($active && $active->user_id !== Auth::id()) {
            $isStale = ! $active->last_seen_at || $active->last_seen_at->lt(now()->subMinutes(2));
            if (! $isStale) {
                session()->flash('error', 'Active scorer is still online. Wait 2 minutes or ask them to Release Scoring.');
                return;
            }
        }

        DB::transaction(function () {
            LocalMatchScorer::where('local_match_id', $this->match->id)
                ->update(['is_active' => false]);

            LocalMatchScorer::where('local_match_id', $this->match->id)
                ->where('user_id', Auth::id())
                ->update([
                    'is_active' => true,
                    'last_seen_at' => now(),
                ]);
        });

        session()->flash('success', 'You have taken over live scoring.');
    }

    public function openWicketModal(): void
    {
        $this->showWicketModal = true;
    }

    public function confirmWicket(): void
    {
        $this->showWicketModal = false;
        $this->scoreBall(0, null, true);
        if (trim($this->newBatsmanName) !== '') {
            $this->strikerName = trim($this->newBatsmanName);
            $this->newBatsmanName = '';
        }
    }

    public function confirmNextBowler(): void
    {
        if (trim($this->nextBowlerName) !== '') {
            $this->bowlerName = trim($this->nextBowlerName);
            $this->nextBowlerName = '';
        }
        $this->showBowlerModal = false;
    }

    public function scoreBall(int $runs, ?string $extraType = null, bool $isWicket = false): void
    {
        $myScorer = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $myScorer || ! $myScorer->is_active) {
            session()->flash('error', 'You are in view-only mode. Take Over to score.');
            return;
        }

        $myScorer->update(['last_seen_at' => now()]);
        $this->inning->refresh();

        $isLegal = $extraType === null;
        $extras = $isLegal ? 0 : 1;
        $totalBallRuns = $runs + $extras;

        $nextBallNumber = ((int) LocalBall::where('local_match_id', $this->match->id)
            ->where('innings_id', $this->inning->id)
            ->max('ball_number')) + 1;

        $overNumber = intdiv($this->inning->legal_balls, 6);
        $ballInOver = ($this->inning->legal_balls % 6) + 1;

        $autoComment = trim($this->manualCommentary) !== ''
            ? trim($this->manualCommentary)
            : $this->buildAutoCommentary($runs, $extraType, $isWicket);

        try {
            DB::transaction(function () use ($nextBallNumber, $overNumber, $ballInOver, $runs, $extras, $extraType, $isWicket, $isLegal, $totalBallRuns, $autoComment) {
                LocalBall::create([
                    'local_match_id' => $this->match->id,
                    'innings_id' => $this->inning->id,
                    'scored_by_user_id' => Auth::id(),
                    'ball_number' => $nextBallNumber,
                    'over_number' => $overNumber,
                    'ball_in_over' => $ballInOver,
                    'striker_name' => $this->strikerName,
                    'non_striker_name' => $this->nonStrikerName,
                    'bowler_name' => $this->bowlerName,
                    'runs' => $runs,
                    'extras' => $extras,
                    'extra_type' => $extraType,
                    'is_wicket' => $isWicket,
                    'wicket_type' => $isWicket ? $this->wicketType : null,
                    'commentary' => $autoComment,
                ]);

                $this->inning->increment('total_runs', $totalBallRuns);
                if ($isWicket) {
                    $this->inning->increment('wickets');
                }
                if ($isLegal) {
                    $this->inning->increment('legal_balls');
                }

                if ($this->match->status === 'upcoming') {
                    $this->match->update(['status' => 'live']);
                }
            });
        } catch (QueryException $e) {
            session()->flash('error', 'Ye ball already scored hai.');
            return;
        }

        $this->manualCommentary = '';
        $this->inning->refresh();

        // Swap strike on odd runs
        if ($runs % 2 === 1) {
            [$this->strikerName, $this->nonStrikerName] = [$this->nonStrikerName, $this->strikerName];
        }

        // Over end: swap strike & prompt for next bowler
        if ($isLegal && $this->inning->legal_balls > 0 && $this->inning->legal_balls % 6 === 0) {
            [$this->strikerName, $this->nonStrikerName] = [$this->nonStrikerName, $this->strikerName];
            $this->showBowlerModal = true;
        }
    }

    public function undoLastBall(): void
    {
        $myScorer = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $myScorer || ! $myScorer->is_active) {
            session()->flash('error', 'Only the active scorer can undo.');
            return;
        }

        $lastBall = LocalBall::where('local_match_id', $this->match->id)
            ->where('innings_id', $this->inning->id)
            ->orderByDesc('ball_number')
            ->first();

        if (! $lastBall) {
            return;
        }

        DB::transaction(function () use ($lastBall) {
            $this->inning->decrement('total_runs', $lastBall->runs + $lastBall->extras);
            if ($lastBall->is_wicket && $this->inning->wickets > 0) {
                $this->inning->decrement('wickets');
            }
            if ($lastBall->extra_type === null && $this->inning->legal_balls > 0) {
                $this->inning->decrement('legal_balls');
            }
            $lastBall->delete();
        });

        $this->inning->refresh();
        session()->flash('success', 'Last ball undone.');
    }

    public function completeMatch(): void
    {
        $this->match->update(['status' => 'completed']);
        $this->inning->update(['status' => 'completed']);
        session()->flash('success', 'Match marked as completed.');
    }

    private function buildAutoCommentary(int $runs, ?string $extraType, bool $isWicket): string
    {
        if ($isWicket) {
            return "{$this->bowlerName} to {$this->strikerName}, OUT! ({$this->wicketType})";
        }
        if ($extraType === 'wide') {
            return "{$this->bowlerName} to {$this->strikerName}, Wide ball.";
        }
        if ($extraType === 'noball') {
            return "{$this->bowlerName} to {$this->strikerName}, No ball!";
        }
        if ($runs === 4) {
            return "{$this->bowlerName} to {$this->strikerName}, FOUR!";
        }
        if ($runs === 6) {
            return "{$this->bowlerName} to {$this->strikerName}, SIX!";
        }

        return "{$this->bowlerName} to {$this->strikerName}, {$runs} " . ($runs === 1 ? 'run' : 'runs') . '.';
    }

    public function render()
    {
        $this->match->load('scorers.user');
        $activeScorer = $this->match->scorers->firstWhere('is_active', true);
        $isActive = $activeScorer && (int) $activeScorer->user_id === (int) Auth::id();
        $recentBalls = LocalBall::where('innings_id', $this->inning->id)
            ->orderByDesc('ball_number')
            ->limit(12)
            ->get();

        $oversFloat = $this->inning->legal_balls > 0 ? ($this->inning->legal_balls / 6) : 0;
        $crr = $oversFloat > 0 ? number_format($this->inning->total_runs / $oversFloat, 2) : '0.00';

        $scorerNames = $this->match->scorers->map(fn ($s) => $s->user?->name)->filter()->implode(' & ');

        return view('livewire.pages.local-match-score', [
            'activeScorer' => $activeScorer,
            'isActive' => $isActive,
            'recentBalls' => $recentBalls,
            'crr' => $crr,
            'scorerNames' => $scorerNames,
        ]);
    }
}
