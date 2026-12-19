<?php

namespace App\Livewire\Pages;

use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeamMember;
use App\Services\LocalCricketNrrService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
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
    public ?LocalInning $firstInning = null;

    // Active players (squad-linked)
    public ?int $strikerMemberId = null;
    public ?int $nonStrikerMemberId = null;
    public ?int $bowlerMemberId = null;
    public ?int $lastOverBowlerMemberId = null;

    public string $strikerName = 'Striker';
    public string $nonStrikerName = 'Non-Striker';
    public string $bowlerName = 'Bowler';
    public string $manualCommentary = '';

    // Pre-match Toss
    public ?int $tossWinnerTeamId = null;
    public string $tossDecision = 'bat';

    // Start Match / 2nd Innings modal
    public bool $showStartModal = false;
    public ?int $startStrikerId = null;
    public ?int $startNonStrikerId = null;
    public ?int $startBowlerId = null;

    // Wicket Modal
    public bool $showWicketModal = false;
    public string $wicketType = 'Bowled';

    // More Actions Bottom-Sheet & Break Statuses
    public bool $showMoreSheet = false;
    public bool $showMidOverBowlerModal = false;
    public ?int $midOverBowlerMemberId = null;
    public bool $showInjuryOptions = false;
    public string $outPlayer = 'striker'; // striker | non_striker
    public ?int $fielderMemberId = null;
    public int $runOutRuns = 0;
    public ?int $newBatsmanMemberId = null;

    // Extras Modal
    public bool $showExtrasModal = false;
    public string $extraModalType = 'wide'; // wide | noball | bye | legbye
    public int $extraAdditionalRuns = 0;

    // Bowler Modal (Over End)
    public bool $showBowlerModal = false;
    public ?int $nextBowlerMemberId = null;

    // Retire Hurt Modal
    public bool $showRetireModal = false;
    public string $retireTarget = 'striker';
    public ?int $retireReplacementMemberId = null;

    // Post-match audited edit
    public bool $showPostEditModal = false;
    public int $editTotalRuns = 0;
    public int $editWickets = 0;
    public int $editLegalBalls = 0;
    public string $editNote = '';

    public function mount(int|LocalMatch $match): void
    {
        $user = Auth::user();
        if (! $user || ($user->is_local_blocked ?? false)) {
            abort(403, 'Your account is restricted from local cricket scoring.');
        }

        $matchId = $match instanceof LocalMatch ? $match->id : $match;
        $this->match = LocalMatch::with(['teamA', 'teamB', 'scorers.user', 'tournament'])
            ->findOrFail($matchId);

        $myScorer = $this->match->scorers->firstWhere('user_id', Auth::id());
        if (! $myScorer) {
            abort(403, 'Only assigned match scorers can access this page.');
        }

        if ($myScorer->is_active) {
            $myScorer->update(['last_seen_at' => now()]);
        }

        $this->tossWinnerTeamId = $this->match->toss_winner_team_id ?: $this->match->team_a_id;
        $this->tossDecision = $this->match->toss_decision ?: 'bat';

        $this->loadInnings();
        $this->syncPlayersFromLastBall();
    }

    private function loadInnings(): void
    {
        $this->firstInning = LocalInning::where('local_match_id', $this->match->id)
            ->where('innings_number', 1)
            ->first();

        $this->inning = LocalInning::where('local_match_id', $this->match->id)
            ->orderByDesc('innings_number')
            ->first();
    }

    private function syncPlayersFromLastBall(): void
    {
        if (! $this->inning) {
            return;
        }

        $lastBall = LocalBall::where('innings_id', $this->inning->id)
            ->orderByDesc('ball_number')
            ->first();

        if ($lastBall) {
            $this->strikerMemberId = $lastBall->striker_member_id;
            $this->nonStrikerMemberId = $lastBall->non_striker_member_id;
            $this->bowlerMemberId = $lastBall->bowler_member_id;
            $this->strikerName = $lastBall->striker_name ?: 'Striker';
            $this->nonStrikerName = $lastBall->non_striker_name ?: 'Non-Striker';
            $this->bowlerName = $lastBall->bowler_name ?: 'Bowler';
        }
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

        if ($active && (int) $active->user_id !== (int) Auth::id()) {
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

    private function ensureActiveScorer(): ?LocalMatchScorer
    {
        $user = Auth::user();
        if (! $user || ($user->is_local_blocked ?? false)) {
            session()->flash('error', 'Your account is restricted from scoring.');
            return null;
        }

        $myScorer = LocalMatchScorer::where('local_match_id', $this->match->id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $myScorer || ! $myScorer->is_active) {
            session()->flash('error', 'You are in view-only mode. Take Over to score.');
            return null;
        }

        $myScorer->update(['last_seen_at' => now()]);
        return $myScorer;
    }

    public function saveToss(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->match->status !== 'scheduled') {
            session()->flash('error', 'Toss can only be recorded before the match starts.');
            return;
        }

        if (! in_array((int) $this->tossWinnerTeamId, [(int) $this->match->team_a_id, (int) $this->match->team_b_id], true)) {
            session()->flash('error', 'Please select a valid toss winner.');
            return;
        }

        if (! in_array($this->tossDecision, ['bat', 'bowl'], true)) {
            session()->flash('error', 'Please select bat or bowl.');
            return;
        }

        $this->match->update([
            'toss_status' => 'completed',
            'toss_winner_team_id' => $this->tossWinnerTeamId,
            'toss_decision' => $this->tossDecision,
        ]);

        $this->match->refresh();
        session()->flash('success', 'Toss recorded! You can now start the match.');
    }

    public function undoToss(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $ballsCount = LocalBall::where('local_match_id', $this->match->id)->count();
        if ($ballsCount > 0 || $this->match->status !== 'scheduled') {
            session()->flash('error', 'Toss cannot be undone after balls have been bowled.');
            return;
        }

        $this->match->update([
            'toss_status' => 'pending',
            'toss_winner_team_id' => null,
            'toss_decision' => null,
        ]);

        $this->match->refresh();
        session()->flash('success', 'Toss reset.');
    }

    public function openStartMatchModal(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->match->status === 'scheduled' && $this->match->toss_status !== 'completed') {
            session()->flash('error', 'Please record the Toss before starting the match.');
            return;
        }

        $this->startStrikerId = null;
        $this->startNonStrikerId = null;
        $this->startBowlerId = null;
        $this->showStartModal = true;
    }

    public function confirmStartInnings(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->startStrikerId || ! $this->startNonStrikerId || ! $this->startBowlerId) {
            session()->flash('error', 'Please select Striker, Non-Striker, and Opening Bowler.');
            return;
        }

        if ($this->startStrikerId === $this->startNonStrikerId) {
            session()->flash('error', 'Striker and Non-Striker must be different players.');
            return;
        }

        [$battingTeamId, $bowlingTeamId, $inningsNumber, $targetRuns] = $this->resolveNextInningsTeams();

        $striker = LocalTeamMember::find($this->startStrikerId);
        $nonStriker = LocalTeamMember::find($this->startNonStrikerId);
        $bowler = LocalTeamMember::find($this->startBowlerId);

        if (! $striker || ! $nonStriker || ! $bowler) {
            session()->flash('error', 'Invalid player selection.');
            return;
        }

        DB::transaction(function () use ($battingTeamId, $bowlingTeamId, $inningsNumber, $targetRuns) {
            $this->inning = LocalInning::firstOrCreate(
                [
                    'local_match_id' => $this->match->id,
                    'innings_number' => $inningsNumber,
                ],
                [
                    'batting_team_id' => $battingTeamId,
                    'bowling_team_id' => $bowlingTeamId,
                    'total_runs' => 0,
                    'wickets' => 0,
                    'legal_balls' => 0,
                    'target_runs' => $targetRuns,
                    'status' => 'live',
                ]
            );

            $this->match->update(['status' => 'live']);
        });

        $this->strikerMemberId = $striker->id;
        $this->nonStrikerMemberId = $nonStriker->id;
        $this->bowlerMemberId = $bowler->id;
        $this->strikerName = $this->formatMemberName($striker);
        $this->nonStrikerName = $this->formatMemberName($nonStriker);
        $this->bowlerName = $this->formatMemberName($bowler);
        $this->lastOverBowlerMemberId = null;

        $this->showStartModal = false;
        $this->loadInnings();
        session()->flash('success', $inningsNumber === 2 ? '2nd Innings started!' : 'Match started!');
    }

    private function resolveNextInningsTeams(): array
    {
        if ($this->match->status === 'innings_break' && $this->firstInning) {
            return [
                $this->firstInning->bowling_team_id,
                $this->firstInning->batting_team_id,
                2,
                $this->firstInning->total_runs + 1,
            ];
        }

        $tossWinner = (int) ($this->match->toss_winner_team_id ?: $this->match->team_a_id);
        $otherTeam = $tossWinner === (int) $this->match->team_a_id
            ? (int) $this->match->team_b_id
            : (int) $this->match->team_a_id;

        if ($this->match->toss_decision === 'bowl') {
            return [$otherTeam, $tossWinner, 1, null];
        }

        return [$tossWinner, $otherTeam, 1, null];
    }

    public function swapStrike(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        [$this->strikerMemberId, $this->nonStrikerMemberId] = [$this->nonStrikerMemberId, $this->strikerMemberId];
        [$this->strikerName, $this->nonStrikerName] = [$this->nonStrikerName, $this->strikerName];
    }

    public function openExtrasModal(string $type): void
    {
        $this->extraModalType = $type;
        $this->extraAdditionalRuns = 0;
        $this->showExtrasModal = true;
    }

    public function confirmExtras(): void
    {
        $this->showExtrasModal = false;
        $this->scoreBall($this->extraAdditionalRuns, $this->extraModalType, false);
    }

    public function openWicketModal(): void
    {
        $this->wicketType = 'Bowled';
        $this->outPlayer = 'striker';
        $this->fielderMemberId = null;
        $this->runOutRuns = 0;
        $this->newBatsmanMemberId = null;
        $this->showWicketModal = true;
    }

    public function confirmWicket(): void
    {
        $maxWickets = max(1, ((int) ($this->match->players_per_side ?: 11)) - 1);
        $willBeAllOut = $this->inning && ($this->inning->wickets + 1) >= $maxWickets;

        $dismissedId = ($this->outPlayer === 'non_striker' && $this->wicketType === 'Run Out')
            ? $this->nonStrikerMemberId
            : $this->strikerMemberId;

        if (! $willBeAllOut) {
            if (! $this->newBatsmanMemberId) {
                session()->flash('error', 'Please select the next batter before continuing.');
                return;
            }
            if ((int) $this->newBatsmanMemberId === (int) $dismissedId) {
                session()->flash('error', 'Next batter cannot be the same as the dismissed batter.');
                return;
            }
        }

        $this->showWicketModal = false;
        $runsBeforeWicket = $this->wicketType === 'Run Out' ? max(0, min(4, $this->runOutRuns)) : 0;

        $this->scoreBall($runsBeforeWicket, null, true);

        if ($this->newBatsmanMemberId) {
            $newBatter = LocalTeamMember::find($this->newBatsmanMemberId);
            if ($newBatter) {
                if ($this->outPlayer === 'non_striker' && $this->wicketType === 'Run Out') {
                    $this->nonStrikerMemberId = $newBatter->id;
                    $this->nonStrikerName = $this->formatMemberName($newBatter);
                } else {
                    $this->strikerMemberId = $newBatter->id;
                    $this->strikerName = $this->formatMemberName($newBatter);
                }
            }
        }
    }

    public function confirmNextBowler(): void
    {
        if (! $this->nextBowlerMemberId) {
            session()->flash('error', 'Please select the next bowler.');
            return;
        }

        if ($this->lastOverBowlerMemberId && (int) $this->nextBowlerMemberId === (int) $this->lastOverBowlerMemberId) {
            session()->flash('error', 'The same bowler cannot bowl consecutive overs.');
            return;
        }

        $bowler = LocalTeamMember::find($this->nextBowlerMemberId);
        if ($bowler) {
            $this->bowlerMemberId = $bowler->id;
            $this->bowlerName = $this->formatMemberName($bowler);
        }

        $this->nextBowlerMemberId = null;
        $this->showBowlerModal = false;
    }

    public function changeMidOverBowler(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->midOverBowlerMemberId) {
            session()->flash('error', 'Please select a replacement bowler.');
            return;
        }

        if ($this->lastOverBowlerMemberId && (int) $this->midOverBowlerMemberId === (int) $this->lastOverBowlerMemberId) {
            session()->flash('error', 'The bowler who bowled the previous completed over cannot bowl this over.');
            return;
        }

        $bowler = LocalTeamMember::find($this->midOverBowlerMemberId);
        if (! $bowler) {
            session()->flash('error', 'Selected bowler not found.');
            return;
        }

        $this->bowlerMemberId = $bowler->id;
        $this->bowlerName = $this->formatMemberName($bowler);
        $this->showMidOverBowlerModal = false;
        $this->showMoreSheet = false;
        $this->midOverBowlerMemberId = null;
        session()->flash('success', 'Mid-over bowler changed to ' . $this->bowlerName);
    }

    public function setLiveBreakStatus(string $type, ?string $role = null): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $label = match ($type) {
            'innings_break' => 'Innings Break',
            'rain_delay' => 'Rain Delay',
            'injury_break' => 'Injury Break - ' . ucfirst($role ?: 'Player'),
            default => 'Match Paused',
        };

        if ($type === 'innings_break') {
            $this->match->update(['status' => LocalMatch::STATUS_INNINGS_BREAK]);
        }

        \Illuminate\Support\Facades\Cache::put("local_match_live_status:{$this->match->id}", [
            'type' => $type,
            'label' => $label,
            'updated_at' => now()->toIso8601String(),
        ], now()->addHours(12));

        $this->showMoreSheet = false;
        $this->showInjuryOptions = false;
        session()->flash('success', "Status updated: {$label}");
    }

    public function openRetireModal(): void
    {
        $this->retireTarget = 'striker';
        $this->retireReplacementMemberId = null;
        $this->showRetireModal = true;
    }

    public function confirmRetireBatter(): void
    {
        if (! $this->ensureActiveScorer() || ! $this->retireReplacementMemberId) {
            return;
        }

        $replacement = LocalTeamMember::find($this->retireReplacementMemberId);
        if ($replacement) {
            if ($this->retireTarget === 'non_striker') {
                $this->nonStrikerMemberId = $replacement->id;
                $this->nonStrikerName = $this->formatMemberName($replacement);
            } else {
                $this->strikerMemberId = $replacement->id;
                $this->strikerName = $this->formatMemberName($replacement);
            }
        }

        $this->showRetireModal = false;
        session()->flash('success', 'Batter replaced.');
    }

    public function pauseMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $this->match->update(['is_paused' => true]);
        $this->match->refresh();
        session()->flash('success', 'Match paused (Rain/Drinks).');
    }

    public function resumeMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $this->match->update(['is_paused' => false]);
        $this->match->refresh();
        session()->flash('success', 'Match resumed.');
    }

    public function scoreBall(int $runs, ?string $extraType = null, bool $isWicket = false): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->inning || $this->match->status !== 'live') {
            session()->flash('error', 'Match must be live to score.');
            return;
        }

        $this->inning->refresh();

        $isLegal = ! in_array($extraType, ['wide', 'noball'], true);
        $extras = in_array($extraType, ['wide', 'noball'], true) ? 1 : 0;
        $totalBallRuns = $runs + $extras;

        $nextBallNumber = ((int) LocalBall::where('local_match_id', $this->match->id)
            ->where('innings_id', $this->inning->id)
            ->max('ball_number')) + 1;

        $overNumber = intdiv($this->inning->legal_balls, 6);
        $ballInOver = ($this->inning->legal_balls % 6) + 1;

        $dismissedMemberId = null;
        if ($isWicket) {
            $dismissedMemberId = ($this->outPlayer === 'non_striker' && $this->wicketType === 'Run Out')
                ? $this->nonStrikerMemberId
                : $this->strikerMemberId;
        }

        $autoComment = trim($this->manualCommentary) !== ''
            ? trim($this->manualCommentary)
            : $this->buildAutoCommentary($runs, $extraType, $isWicket);

        try {
            DB::transaction(function () use (
                $nextBallNumber, $overNumber, $ballInOver, $runs, $extras, $extraType,
                $isWicket, $isLegal, $totalBallRuns, $autoComment, $dismissedMemberId
            ) {
                LocalBall::create([
                    'local_match_id' => $this->match->id,
                    'innings_id' => $this->inning->id,
                    'scored_by_user_id' => Auth::id(),
                    'ball_number' => $nextBallNumber,
                    'over_number' => $overNumber,
                    'ball_in_over' => $ballInOver,
                    'striker_member_id' => $this->strikerMemberId,
                    'non_striker_member_id' => $this->nonStrikerMemberId,
                    'bowler_member_id' => $this->bowlerMemberId,
                    'striker_name' => $this->strikerName,
                    'non_striker_name' => $this->nonStrikerName,
                    'bowler_name' => $this->bowlerName,
                    'runs' => $runs,
                    'extras' => $extras,
                    'extra_type' => $extraType,
                    'is_wicket' => $isWicket,
                    'wicket_type' => $isWicket ? $this->wicketType : null,
                    'dismissed_member_id' => $dismissedMemberId,
                    'fielder_member_id' => $isWicket ? $this->fielderMemberId : null,
                    'run_out_runs' => ($isWicket && $this->wicketType === 'Run Out') ? $runs : 0,
                    'commentary' => $autoComment,
                ]);

                $this->inning->increment('total_runs', $totalBallRuns);
                if ($isWicket) {
                    $this->inning->increment('wickets');
                }
                if ($isLegal) {
                    $this->inning->increment('legal_balls');
                }
            });
        } catch (QueryException $e) {
            session()->flash('error', 'Duplicate ball prevented.');
            return;
        }

        $this->manualCommentary = '';
        $this->inning->refresh();

        // Auto strike rotation on odd runs
        if ($runs % 2 === 1) {
            $this->swapStrike();
        }

        // Check innings / match completion
        $maxOvers = (int) ($this->match->max_overs ?: $this->match->overs ?: 20);
        $maxLegalBalls = $maxOvers * 6;
        $maxWickets = max(1, ((int) ($this->match->players_per_side ?: 11)) - 1);

        $isTargetChased = $this->inning->innings_number === 2
            && $this->inning->target_runs !== null
            && $this->inning->total_runs >= $this->inning->target_runs;

        $isInningsFinished = $isTargetChased
            || $this->inning->legal_balls >= $maxLegalBalls
            || $this->inning->wickets >= $maxWickets;

        if ($isInningsFinished) {
            $this->handleInningsEnd();
            return;
        }

        // Over end: swap strike & prompt for next bowler
        if ($isLegal && $this->inning->legal_balls > 0 && $this->inning->legal_balls % 6 === 0) {
            $this->lastOverBowlerMemberId = $this->bowlerMemberId;
            $this->swapStrike();
            $this->showBowlerModal = true;
        }
    }

    private function handleInningsEnd(): void
    {
        $this->inning->update(['status' => 'completed']);

        if ($this->inning->innings_number === 1) {
            $this->match->update(['status' => 'innings_break']);
            $this->match->refresh();
            session()->flash('success', '1st Innings completed! Ready for 2nd Innings.');
            return;
        }

        $this->finalizeMatch();
    }

    private function finalizeMatch(): void
    {
        $this->match->update(['status' => 'completed']);
        $this->match->refresh();

        if ($this->match->local_tournament_id) {
            app(LocalCricketNrrService::class)->updateTeamNRR($this->match);
        }

        session()->flash('success', 'Match completed!');
    }

    public function undoLastBall(): void
    {
        if (! $this->ensureActiveScorer() || ! $this->inning) {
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
            if (! in_array($lastBall->extra_type, ['wide', 'noball'], true) && $this->inning->legal_balls > 0) {
                $this->inning->decrement('legal_balls');
            }

            $this->strikerMemberId = $lastBall->striker_member_id;
            $this->nonStrikerMemberId = $lastBall->non_striker_member_id;
            $this->bowlerMemberId = $lastBall->bowler_member_id;
            $this->strikerName = $lastBall->striker_name ?: 'Striker';
            $this->nonStrikerName = $lastBall->non_striker_name ?: 'Non-Striker';
            $this->bowlerName = $lastBall->bowler_name ?: 'Bowler';

            $lastBall->delete();
        });

        $this->inning->refresh();
        session()->flash('success', 'Last ball undone.');
    }

    public function completeMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->inning) {
            $this->inning->update(['status' => 'completed']);
        }
        $this->finalizeMatch();
    }

    public function openPostEditModal(): void
    {
        if (! $this->inning) {
            return;
        }
        $this->editTotalRuns = $this->inning->total_runs;
        $this->editWickets = $this->inning->wickets;
        $this->editLegalBalls = $this->inning->legal_balls;
        $this->editNote = '';
        $this->showPostEditModal = true;
    }

    public function savePostMatchEdit(): void
    {
        if (! $this->ensureActiveScorer() || ! $this->inning) {
            return;
        }

        $within24h = $this->match->updated_at && $this->match->updated_at->gt(now()->subHours(24));
        if (! $within24h && ! ($this->match->is_edit_unlocked ?? false)) {
            session()->flash('error', 'Post-match edit window (24h) has expired. Ask Organiser/Admin to unlock.');
            return;
        }

        if (trim($this->editNote) === '') {
            session()->flash('error', 'An edit note is required for audit logging.');
            return;
        }

        DB::transaction(function () {
            $this->inning->update([
                'total_runs' => max(0, $this->editTotalRuns),
                'wickets' => max(0, $this->editWickets),
                'legal_balls' => max(0, $this->editLegalBalls),
            ]);

            LocalMatchEdit::create([
                'local_match_id' => $this->match->id,
                'edited_by_user_id' => Auth::id(),
                'edit_note' => trim($this->editNote),
            ]);
        });

        $this->showPostEditModal = false;
        $this->inning->refresh();
        session()->flash('success', 'Scorecard correction saved & audited.');
    }

    private function formatMemberName(LocalTeamMember $member): string
    {
        $name = $member->player_name ?: ($member->user?->name ?? 'Player');
        return ($member->user_id && $member->is_verified) ? $name : "{$name} (Unverified)";
    }

    private function buildAutoCommentary(int $runs, ?string $extraType, bool $isWicket): string
    {
        if ($isWicket) {
            return "{$this->bowlerName} to {$this->strikerName}, OUT! ({$this->wicketType})";
        }
        if ($extraType === 'wide') {
            return "{$this->bowlerName} to {$this->strikerName}, Wide" . ($runs > 0 ? " + {$runs}" : '') . '.';
        }
        if ($extraType === 'noball') {
            return "{$this->bowlerName} to {$this->strikerName}, No ball" . ($runs > 0 ? " + {$runs}" : '') . '!';
        }
        if ($extraType === 'bye') {
            return "{$this->bowlerName} to {$this->strikerName}, {$runs} Bye(s).";
        }
        if ($extraType === 'legbye') {
            return "{$this->bowlerName} to {$this->strikerName}, {$runs} Leg Bye(s).";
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

        $battingTeamId = $this->inning?->batting_team_id ?? $this->resolveNextInningsTeams()[0];
        $bowlingTeamId = $this->inning?->bowling_team_id ?? $this->resolveNextInningsTeams()[1];

        $battingSquad = LocalTeamMember::with('user')
            ->where('local_team_id', $battingTeamId)
            ->where('status', 'active')
            ->orderBy('player_name')
            ->get();

        $bowlingSquad = LocalTeamMember::with('user')
            ->where('local_team_id', $bowlingTeamId)
            ->where('status', 'active')
            ->orderBy('player_name')
            ->get();

        $recentBalls = $this->inning
            ? LocalBall::where('innings_id', $this->inning->id)->orderByDesc('ball_number')->limit(12)->get()
            : collect();

        $currentOverBalls = $this->inning
            ? LocalBall::where('innings_id', $this->inning->id)
                ->where('over_number', intdiv($this->inning->legal_balls, 6))
                ->orderBy('ball_number')
                ->get()
            : collect();

        $oversFloat = ($this->inning && $this->inning->legal_balls > 0) ? ($this->inning->legal_balls / 6) : 0;
        $crr = $oversFloat > 0 ? number_format($this->inning->total_runs / $oversFloat, 2) : '0.00';

        // 2nd innings chase metrics
        $runsNeeded = null;
        $ballsRemaining = null;
        $rrr = null;
        if ($this->inning && $this->inning->innings_number === 2 && $this->inning->target_runs !== null) {
            $maxBalls = ((int) ($this->match->max_overs ?: $this->match->overs ?: 20)) * 6;
            $runsNeeded = max(0, $this->inning->target_runs - $this->inning->total_runs);
            $ballsRemaining = max(0, $maxBalls - $this->inning->legal_balls);
            $rrr = $ballsRemaining > 0 ? number_format(($runsNeeded / $ballsRemaining) * 6, 2) : '0.00';
        }

        $scorerNames = $this->match->scorers->map(fn ($s) => $s->user?->name)->filter()->implode(' & ');
        $ballsCount = LocalBall::where('local_match_id', $this->match->id)->count();

        return view('livewire.pages.local-match-score', [
            'activeScorer' => $activeScorer,
            'isActive' => $isActive,
            'battingSquad' => $battingSquad,
            'bowlingSquad' => $bowlingSquad,
            'recentBalls' => $recentBalls,
            'currentOverBalls' => $currentOverBalls,
            'crr' => $crr,
            'runsNeeded' => $runsNeeded,
            'ballsRemaining' => $ballsRemaining,
            'rrr' => $rrr,
            'scorerNames' => $scorerNames,
            'ballsCount' => $ballsCount,
        ]);
    }
}
