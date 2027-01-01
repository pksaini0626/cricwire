<?php

namespace App\Livewire\Pages;

use App\Models\LocalBall;
use App\Models\LocalInning;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalMatchUpdate;
use App\Models\LocalTeamMember;
use App\Services\LocalCricketNoteService;
use App\Services\LocalCricketNrrService;
use App\Services\LocalMatchScorecardService;
use App\Services\LocalMatchService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

    // Scorer Squad-Lock Approval modal (Step 1 Team A -> Step 2 Team B)
    public bool $showSquadLockModal = false;
    public string $squadLockStep = 'team_a';
    public array $selectedTeamAMemberIds = [];
    public array $selectedTeamBMemberIds = [];

    // Active player selector modal (change/pick striker, non-striker, bowler anytime)
    public bool $showPlayerSelectModal = false;
    public ?int $selectStrikerId = null;
    public ?int $selectNonStrikerId = null;
    public ?int $selectBowlerId = null;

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

    // Undo confirmation modal
    public bool $showUndoModal = false;
    public ?array $undoPreview = null;

    // Ball Note bottom sheet
    public bool $showBallNoteModal = false;
    public ?int $noteBallId = null;
    public string $noteBallSummary = '';
    public string $noteText = '';
    public array $noteQuickChips = [];
    public bool $noteHasExisting = false;
    public bool $showMobileCommentaryPreview = false;

    // Match Update bottom sheet
    public bool $showMatchUpdateModal = false;
    public ?int $editingMatchUpdateId = null;
    public string $matchUpdateType = 'rain_delay';
    public string $matchUpdateMessage = '';

    // End Match Modal (Finished / Tied / Draw / Cancelled) & Man of the Match
    public bool $showEndMatchModal = false;
    public string $endMatchStatus = 'finished'; // finished | tied | draw | cancelled
    public string $endMatchReason = '';
    public bool $showMomModal = false;
    public ?int $selectedMomMemberId = null;

    // Match timing & delay actions (Phase 2B)
    public bool $showTimingSheet = false;
    public string $timingForm = '';
    public string $timingReason = 'rain';
    public string $timingNote = '';
    public string $timingExpectedUpdate = '';
    public string $timingNewOvers = '';
    public string $timingTargetRuns = '';
    public string $timingTargetReason = '';
    public string $timingError = '';

    // Broadcast Overlay (PRISM Live / OBS / YouTube)
    public bool $showStreamModal = false;
    public ?string $overlayUrl = null;
    public string $overlayTheme = 'daylight';
    public bool $canRotateOverlayToken = false;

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
            $this->strikerName = str_replace(' (Unverified)', '', $lastBall->striker_name ?: 'Striker');
            $this->nonStrikerName = str_replace(' (Unverified)', '', $lastBall->non_striker_name ?: 'Non-Striker');
            $this->bowlerName = str_replace(' (Unverified)', '', $lastBall->bowler_name ?: 'Bowler');

            // Apply post-ball strike rotation so page refresh keeps the correct batter on strike.
            $isLegalLastBall = ! in_array($lastBall->extra_type, ['wide', 'noball'], true);
            $isOverEnd = $isLegalLastBall && (int) $lastBall->ball_in_over === 6;

            if ($this->shouldSwapStrikeAfterBall((int) $lastBall->runs, $lastBall->extra_type, $isOverEnd)) {
                [$this->strikerMemberId, $this->nonStrikerMemberId] = [$this->nonStrikerMemberId, $this->strikerMemberId];
                [$this->strikerName, $this->nonStrikerName] = [$this->nonStrikerName, $this->strikerName];
            }

            if ($isOverEnd) {
                $this->lastOverBowlerMemberId = $lastBall->bowler_member_id;
            }
        }
    }

    /**
     * Cricket strike rotation rules engine:
     * - Odd runs scored (1, 3, 5... including additional runs on WD/NB and runs on B/LB) rotate strike.
     * - Even runs (0, 2, 4, 6... including WD+0, WD+2, NB+0, NB+2, B+2, LB+2) do NOT rotate strike.
     * - At end of a legal over (ball 6), batters also switch ends (cancels out an odd-run swap on ball 6).
     */
    private function shouldSwapStrikeAfterBall(int $runs, ?string $extraType, bool $isOverEnd): bool
    {
        $oddRunSwap = ($runs % 2) === 1;

        return $isOverEnd ? ! $oddRunSwap : $oddRunSwap;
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

        if (! $myScorer->last_seen_at || $myScorer->last_seen_at->lt(now()->subSeconds(60))) {
            $myScorer->update(['last_seen_at' => now()]);
        }
        return $myScorer;
    }

    public function saveToss(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->inning || ! in_array($this->match->status, ['scheduled', 'live'], true)) {
            session()->flash('error', 'Toss can only be recorded before the first ball/innings starts.');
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
        session()->flash('success', 'Toss recorded! Now select opening players to start the match.');
    }

    public function undoToss(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $ballsCount = LocalBall::where('local_match_id', $this->match->id)->count();
        if ($ballsCount > 0 || $this->inning || ! in_array($this->match->status, ['scheduled', 'live'], true)) {
            session()->flash('error', 'Toss cannot be undone after the innings has started.');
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

        $isPreInnings = ! $this->inning && in_array($this->match->status, ['scheduled', 'live'], true);

        if ($isPreInnings && $this->match->toss_status !== 'completed') {
            session()->flash('error', 'Please declare the Toss before starting the match.');
            return;
        }

        if ($isPreInnings && ! app(LocalMatchScorecardService::class)->areBothSquadsLocked($this->match)) {
            $limit = max(1, (int) ($this->match->challenge?->players_per_side ?: $this->match->players_per_side ?: 11));
            $this->selectedTeamAMemberIds = LocalTeamMember::where('local_team_id', $this->match->team_a_id)
                ->where('status', 'active')
                ->orderBy('id')->limit($limit)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->selectedTeamBMemberIds = LocalTeamMember::where('local_team_id', $this->match->team_b_id)
                ->where('status', 'active')
                ->orderBy('id')->limit($limit)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->squadLockStep = 'team_a';
            $this->showSquadLockModal = true;
            return;
        }

        $this->startStrikerId = null;
        $this->startNonStrikerId = null;
        $this->startBowlerId = null;
        $this->showStartModal = true;
    }

    public function confirmSquadLockStep(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $required = max(1, (int) ($this->match->challenge?->players_per_side ?: $this->match->players_per_side ?: 11));

        if ($this->squadLockStep === 'team_a') {
            $activeCountA = LocalTeamMember::where('local_team_id', $this->match->team_a_id)->where('status', 'active')->count();
            $expectedA = min($required, $activeCountA);
            $selectedA = array_values(array_unique(array_map('intval', $this->selectedTeamAMemberIds)));
            if (empty($selectedA)) {
                session()->flash('error', 'Select players for ' . ($this->match->teamA?->name ?: 'Team A') . '.');
                return;
            }
            if ($activeCountA >= $required && count($selectedA) !== $required) {
                session()->flash('error', "Please select exactly {$required} players for " . ($this->match->teamA?->name ?: 'Team A') . '.');
                return;
            }
            if (count($selectedA) < $expectedA) {
                session()->flash('error', "Please select {$expectedA} players for " . ($this->match->teamA?->name ?: 'Team A') . '.');
                return;
            }
            $this->selectedTeamAMemberIds = $selectedA;
            $this->squadLockStep = 'team_b';
            return;
        }

        $activeCountB = LocalTeamMember::where('local_team_id', $this->match->team_b_id)->where('status', 'active')->count();
        $expectedB = min($required, $activeCountB);
        $selectedB = array_values(array_unique(array_map('intval', $this->selectedTeamBMemberIds)));
        if (empty($selectedB)) {
            session()->flash('error', 'Select players for ' . ($this->match->teamB?->name ?: 'Team B') . '.');
            return;
        }
        if ($activeCountB >= $required && count($selectedB) !== $required) {
            session()->flash('error', "Please select exactly {$required} players for " . ($this->match->teamB?->name ?: 'Team B') . '.');
            return;
        }
        if (count($selectedB) < $expectedB) {
            session()->flash('error', "Please select {$expectedB} players for " . ($this->match->teamB?->name ?: 'Team B') . '.');
            return;
        }
        $this->selectedTeamBMemberIds = $selectedB;

        // Persist locked playing squads for challenge matches when source_id exists
        if ($this->match->isChallenge() && $this->match->source_id) {
            $lockedAt = now();
            DB::transaction(function () use ($lockedAt) {
                $challenge = \App\Models\TeamChallenge::find($this->match->source_id);

                foreach ([[$this->match->team_a_id, $this->selectedTeamAMemberIds], [$this->match->team_b_id, $this->selectedTeamBMemberIds]] as [$teamId, $ids]) {
                    \App\Models\TeamChallengeSquad::where('team_challenge_id', $this->match->source_id)
                        ->where('local_team_id', $teamId)
                        ->delete();

                    foreach ($ids as $mid) {
                        \App\Models\TeamChallengeSquad::create([
                            'team_challenge_id' => $this->match->source_id,
                            'local_team_id' => $teamId,
                            'local_team_member_id' => (int) $mid,
                            'selection_type' => \App\Models\TeamChallengeSquad::TYPE_FINAL,
                            'is_extra' => false,
                            'locked_at' => $lockedAt,
                        ]);
                    }

                    if ($challenge) {
                        if ((int) $challenge->challenger_team_id === (int) $teamId) {
                            $challenge->challenger_squad_locked_at = $lockedAt;
                        } elseif ((int) $challenge->opponent_team_id === (int) $teamId) {
                            $challenge->opponent_squad_locked_at = $lockedAt;
                        }
                    }
                }

                if ($challenge) {
                    $challenge->save();
                }
            });

            $this->match->unsetRelation('challenge');
        }

        $this->showSquadLockModal = false;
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

        if ($inningsNumber === 1 && ! app(LocalMatchScorecardService::class)->areBothSquadsLocked($this->match)) {
            $required = (int) ($this->match->challenge?->players_per_side ?: $this->match->players_per_side ?: 11);
            session()->flash('error', "Both teams must lock their Playing {$required} squad before starting the 1st innings.");
            return;
        }

        if (
            ! $this->isMemberAllowedForTeam((int) $this->startStrikerId, (int) $battingTeamId)
            || ! $this->isMemberAllowedForTeam((int) $this->startNonStrikerId, (int) $battingTeamId)
            || ! $this->isMemberAllowedForTeam((int) $this->startBowlerId, (int) $bowlingTeamId)
        ) {
            session()->flash('error', 'Selected players must belong to each team\'s locked Playing Squad.');
            return;
        }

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

            $this->match->update([
                'status' => 'live',
                'actual_start_at' => $this->match->actual_start_at ?: now(),
            ]);
        });

        $this->strikerMemberId = $striker->id;
        $this->nonStrikerMemberId = $nonStriker->id;
        $this->bowlerMemberId = $bowler->id;
        $this->strikerName = $this->formatMemberName($striker);
        $this->nonStrikerName = $this->formatMemberName($nonStriker);
        $this->bowlerName = $this->formatMemberName($bowler);
        $this->lastOverBowlerMemberId = null;

        $this->showStartModal = false;
        Cache::forget("local_match_live_status:{$this->match->id}");
        $this->loadInnings();
        session()->flash('success', $inningsNumber === 2 ? '2nd Innings started!' : 'Match started!');
    }

    private function resolveNextInningsTeams(): array
    {
        $tossWinner = (int) ($this->match->toss_winner_team_id ?: $this->match->team_a_id);
        $otherTeam = $tossWinner === (int) $this->match->team_a_id
            ? (int) $this->match->team_b_id
            : (int) $this->match->team_a_id;

        $firstBattingTeamId = $this->match->toss_decision === 'bowl' ? $otherTeam : $tossWinner;
        $firstBowlingTeamId = $firstBattingTeamId === (int) $this->match->team_a_id
            ? (int) $this->match->team_b_id
            : (int) $this->match->team_a_id;

        if ($this->match->status === LocalMatch::STATUS_INNINGS_BREAK) {
            return [
                $firstBowlingTeamId,
                $firstBattingTeamId,
                2,
                ($this->firstInning ? (int) $this->firstInning->total_runs : 0) + 1,
            ];
        }

        return [$firstBattingTeamId, $firstBowlingTeamId, 1, null];
    }

    public function openPlayerSelectModal(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->inning) {
            $this->openStartMatchModal();
            return;
        }

        $this->selectStrikerId = $this->strikerMemberId;
        $this->selectNonStrikerId = $this->nonStrikerMemberId;
        $this->selectBowlerId = $this->bowlerMemberId;
        $this->showPlayerSelectModal = true;
    }

    public function confirmActivePlayers(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->inning) {
            $this->showPlayerSelectModal = false;
            $this->openStartMatchModal();
            return;
        }

        if (! $this->selectStrikerId || ! $this->selectNonStrikerId || ! $this->selectBowlerId) {
            session()->flash('error', 'Please select Striker, Non-Striker, and Bowler.');
            return;
        }

        if ((int) $this->selectStrikerId === (int) $this->selectNonStrikerId) {
            session()->flash('error', 'Striker and Non-Striker must be different players.');
            return;
        }

        if (
            $this->isMemberDismissedInCurrentInnings((int) $this->selectStrikerId)
            || $this->isMemberDismissedInCurrentInnings((int) $this->selectNonStrikerId)
        ) {
            session()->flash('error', 'A dismissed batter cannot be selected to bat again in this innings.');
            return;
        }

        if (
            ! $this->isMemberAllowedForTeam((int) $this->selectStrikerId, (int) $this->inning->batting_team_id)
            || ! $this->isMemberAllowedForTeam((int) $this->selectNonStrikerId, (int) $this->inning->batting_team_id)
            || ! $this->isMemberAllowedForTeam((int) $this->selectBowlerId, (int) $this->inning->bowling_team_id)
        ) {
            session()->flash('error', 'Selected players must belong to each team\'s Playing Squad.');
            return;
        }

        $striker = LocalTeamMember::find($this->selectStrikerId);
        $nonStriker = LocalTeamMember::find($this->selectNonStrikerId);
        $bowler = LocalTeamMember::find($this->selectBowlerId);

        if (! $striker || ! $nonStriker || ! $bowler) {
            session()->flash('error', 'Invalid player selection.');
            return;
        }

        $this->strikerMemberId = $striker->id;
        $this->nonStrikerMemberId = $nonStriker->id;
        $this->bowlerMemberId = $bowler->id;
        $this->strikerName = $this->formatMemberName($striker);
        $this->nonStrikerName = $this->formatMemberName($nonStriker);
        $this->bowlerName = $this->formatMemberName($bowler);

        $this->showPlayerSelectModal = false;
        session()->flash('success', 'Active players updated.');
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
            $otherEndId = ($this->outPlayer === 'non_striker' && $this->wicketType === 'Run Out')
                ? $this->strikerMemberId
                : $this->nonStrikerMemberId;
            if ($otherEndId && (int) $this->newBatsmanMemberId === (int) $otherEndId) {
                session()->flash('error', 'This batter is already batting at the other end.');
                return;
            }
            if ($this->inning && $this->isMemberDismissedInCurrentInnings((int) $this->newBatsmanMemberId)) {
                session()->flash('error', 'This batter is already out in this innings. Select a fresh batter.');
                return;
            }
            if ($this->inning && ! $this->isMemberAllowedForTeam((int) $this->newBatsmanMemberId, (int) $this->inning->batting_team_id)) {
                session()->flash('error', 'Next batter must belong to the locked Playing Squad.');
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

        if ($this->inning && ! $this->isMemberAllowedForTeam((int) $this->nextBowlerMemberId, (int) $this->inning->bowling_team_id)) {
            session()->flash('error', 'Bowler must belong to the locked Playing Squad.');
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

        if ($this->inning && ! $this->isMemberAllowedForTeam((int) $this->midOverBowlerMemberId, (int) $this->inning->bowling_team_id)) {
            session()->flash('error', 'Replacement bowler must belong to the locked Playing Squad.');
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

        $this->match->update(['is_paused' => true]);
        $this->match->refresh();
        app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($this->match, 'status');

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

        if ($this->inning && $this->isMemberDismissedInCurrentInnings((int) $this->retireReplacementMemberId)) {
            session()->flash('error', 'A dismissed batter cannot replace a retired batter.');
            return;
        }
        if (in_array((int) $this->retireReplacementMemberId, array_filter([(int) $this->strikerMemberId, (int) $this->nonStrikerMemberId]), true)) {
            session()->flash('error', 'Selected player is already batting.');
            return;
        }
        if ($this->inning && ! $this->isMemberAllowedForTeam((int) $this->retireReplacementMemberId, (int) $this->inning->batting_team_id)) {
            session()->flash('error', 'Replacement batter must belong to the locked Playing Squad.');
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
        Cache::put("local_match_live_status:{$this->match->id}", [
            'type' => 'paused',
            'label' => 'Match Paused',
            'updated_at' => now()->toIso8601String(),
        ], now()->addHours(12));
        $this->match->refresh();
        app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($this->match, 'status');
        session()->flash('success', 'Match paused (Rain/Drinks/Injury).');
    }

    public function resumeMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        $this->match->update(['is_paused' => false]);
        Cache::forget("local_match_live_status:{$this->match->id}");
        $this->match->refresh();
        app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($this->match, 'status');
        session()->flash('success', 'Match resumed.');
    }

    public function scoreBall(int $runs, ?string $extraType = null, bool $isWicket = false, ?string $idempotencyKey = null): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->match->tournament_id && $this->match->status === LocalMatch::STATUS_COMPLETED && ! ($this->match->is_edit_unlocked ?? false)) {
            session()->flash('error', 'Completed tournament match is locked. Only the Tournament Organiser can unlock it.');
            return;
        }

        if (! $this->inning) {
            session()->flash('error', 'Please complete Toss, lock squads, and select opening players to start scoring.');
            $this->openStartMatchModal();
            return;
        }

        if ($this->match->status !== 'live') {
            session()->flash('error', 'Match must be live to score.');
            return;
        }

        if (! $this->strikerMemberId || ! $this->nonStrikerMemberId || ! $this->bowlerMemberId) {
            session()->flash('error', 'Please select Striker, Non-Striker, and Bowler before scoring.');
            $this->openPlayerSelectModal();
            return;
        }

        if (filled($idempotencyKey)) {
            $alreadyRecorded = LocalBall::where('local_match_id', $this->match->id)
                ->where('idempotency_key', $idempotencyKey)
                ->exists();
            if ($alreadyRecorded) {
                return;
            }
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
                $isWicket, $isLegal, $totalBallRuns, $autoComment, $dismissedMemberId, $idempotencyKey
            ) {
                LocalBall::create([
                    'local_match_id' => $this->match->id,
                    'innings_id' => $this->inning->id,
                    'scored_by_user_id' => Auth::id(),
                    'ball_number' => $nextBallNumber,
                    'idempotency_key' => filled($idempotencyKey) ? $idempotencyKey : null,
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
        $freshMatch = $this->match->fresh();
        app(\App\Services\OverlaySnapshotPublisher::class)->publish($freshMatch);
        app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($freshMatch, 'ball');
        $this->dispatch('ball-scored');

        // Apply cricket strike-rotation rules engine (runs + extras + over end)
        $isOverEnd = $isLegal && $this->inning->legal_balls > 0 && ($this->inning->legal_balls % 6) === 0;
        $shouldSwap = $this->shouldSwapStrikeAfterBall($runs, $extraType, $isOverEnd);

        if ($shouldSwap) {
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

        // Over end: prompt for next bowler
        if ($isOverEnd) {
            $this->lastOverBowlerMemberId = $this->bowlerMemberId;
            $this->showBowlerModal = true;
            session()->flash('success', "Over complete! Strike: {$this->strikerName} *");
        } elseif ($shouldSwap) {
            session()->flash('success', "↻ Strike rotated — {$this->strikerName} * now on strike");
        }
    }

    private function handleInningsEnd(): void
    {
        $this->inning->update(['status' => 'completed']);
        Cache::forget("local_match_live_status:{$this->match->id}");

        if ($this->inning->innings_number === 1) {
            $this->match->update(['status' => LocalMatch::STATUS_INNINGS_BREAK]);
            $this->match->refresh();
            $this->loadInnings();
            app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($this->match, 'innings_end');
            session()->flash('success', '1st Innings completed! Ready for 2nd Innings.');
            return;
        }

        $this->finalizeMatch();
    }

    private function finalizeMatch(): void
    {
        Cache::forget("local_match_live_status:{$this->match->id}");
        $this->match = app(LocalMatchScorecardService::class)->calculateAndStoreResult($this->match, true);
        $this->loadInnings();
        app(\App\Services\LocalMatchLiveSnapshotService::class)->publishLiveUpdate($this->match, 'match_complete');

        $matchService = app(LocalMatchService::class);
        $matchService->notifyUsers(
            $matchService->matchCaptains($this->match),
            'local_match_pending_confirmation',
            'Match Result Pending Confirmation',
            "{$this->match->teamA?->name} vs {$this->match->teamB?->name}: {$this->match->result_text}. Please confirm or dispute within 6 hours.",
            $this->match->canonicalUrl(),
            ['local_match_id' => $this->match->id]
        );

        session()->flash('success', 'Match scoring finished! Result is pending captain confirmation.');
    }

    public function openUndoModal(): void
    {
        if (! $this->ensureActiveScorer() || ! $this->inning) {
            return;
        }

        if (! $this->canUndoCurrentInningsBall()) {
            return;
        }

        if ($this->match->tournament_id && $this->match->status === LocalMatch::STATUS_COMPLETED && ! ($this->match->is_edit_unlocked ?? false)) {
            session()->flash('error', 'Completed tournament match is locked. Only the Tournament Organiser can unlock it.');
            return;
        }

        $lastBall = LocalBall::where('local_match_id', $this->match->id)
            ->where('innings_id', $this->inning->id)
            ->orderByDesc('ball_number')
            ->first();

        if (! $lastBall) {
            session()->flash('error', 'No ball to undo in the current innings.');
            return;
        }

        $this->undoPreview = [
            'ball_number' => $lastBall->ball_number,
            'over_display' => $lastBall->over_number . '.' . $lastBall->ball_in_over,
            'striker' => $lastBall->striker_name,
            'bowler' => $lastBall->bowler_name,
            'runs_text' => $lastBall->is_wicket
                ? 'WICKET (' . ($lastBall->wicket_type ?: 'Out') . ')'
                : (($lastBall->extra_type ? strtoupper($lastBall->extra_type) . ' + ' : '') . ($lastBall->runs + $lastBall->extras) . ' runs'),
            'commentary' => $lastBall->commentary,
        ];
        $this->showUndoModal = true;
    }

    public function confirmUndoLastBall(): void
    {
        $this->showUndoModal = false;
        $this->undoPreview = null;
        $this->undoLastBall();
    }

    private function canUndoCurrentInningsBall(): bool
    {
        if (! $this->inning) {
            return false;
        }

        if ($this->inning->innings_number === 1) {
            $secondInningsExists = LocalInning::where('local_match_id', $this->match->id)
                ->where('innings_number', 2)
                ->exists();
            if ($secondInningsExists) {
                session()->flash('error', '1st innings balls cannot be undone after the 2nd innings has started.');
                return false;
            }
        }

        if (! empty($this->match->captain_a_confirmed_at) || ! empty($this->match->captain_b_confirmed_at)) {
            session()->flash('error', 'Cannot undo balls after a captain has confirmed the result.');
            return false;
        }

        return true;
    }

    public function undoLastBall(): void
    {
        if (! $this->ensureActiveScorer() || ! $this->inning) {
            return;
        }

        if (! $this->canUndoCurrentInningsBall()) {
            return;
        }

        if ($this->match->tournament_id && $this->match->status === LocalMatch::STATUS_COMPLETED && ! ($this->match->is_edit_unlocked ?? false)) {
            session()->flash('error', 'Completed tournament match is locked. Only the Tournament Organiser can unlock it.');
            return;
        }

        $lastBall = LocalBall::where('local_match_id', $this->match->id)
            ->where('innings_id', $this->inning->id)
            ->orderByDesc('ball_number')
            ->first();

        if (! $lastBall) {
            session()->flash('error', 'No ball to undo in the current innings.');
            return;
        }

        DB::transaction(function () use ($lastBall) {
            $auditNote = "Undid ball #{$lastBall->ball_number} ({$lastBall->over_number}.{$lastBall->ball_in_over}): "
                . ($lastBall->commentary ?: "{$lastBall->bowler_name} to {$lastBall->striker_name}");

            $this->strikerMemberId = $lastBall->striker_member_id;
            $this->nonStrikerMemberId = $lastBall->non_striker_member_id;
            $this->bowlerMemberId = $lastBall->bowler_member_id;
            $this->strikerName = str_replace(' (Unverified)', '', $lastBall->striker_name ?: 'Striker');
            $this->nonStrikerName = str_replace(' (Unverified)', '', $lastBall->non_striker_name ?: 'Non-Striker');
            $this->bowlerName = str_replace(' (Unverified)', '', $lastBall->bowler_name ?: 'Bowler');

            $previousBallId = LocalBall::where('local_match_id', $this->match->id)
                ->where('id', '<', $lastBall->id)
                ->orderByDesc('id')
                ->value('id');

            LocalMatchUpdate::where('local_match_id', $this->match->id)
                ->where('after_ball_id', $lastBall->id)
                ->update(['after_ball_id' => $previousBallId]);

            $lastBall->delete();

            // Recalculate innings totals from remaining ball records
            $remainingBalls = LocalBall::where('innings_id', $this->inning->id)
                ->orderBy('ball_number')
                ->get();

            $recalculatedRuns = $remainingBalls->sum(fn (LocalBall $b) => (int) $b->runs + (int) $b->extras);
            $recalculatedWickets = $remainingBalls->where('is_wicket', true)->count();
            $recalculatedLegalBalls = $remainingBalls->filter(fn (LocalBall $b) => ! in_array($b->extra_type, ['wide', 'noball'], true))->count();

            $this->inning->update([
                'total_runs' => $recalculatedRuns,
                'wickets' => $recalculatedWickets,
                'legal_balls' => $recalculatedLegalBalls,
                'status' => 'live',
            ]);

            // Update lastOverBowlerMemberId from remaining balls
            $currentOver = intdiv($recalculatedLegalBalls, 6);
            if ($currentOver > 0) {
                $prevOverBall = $remainingBalls
                    ->where('over_number', $currentOver - 1)
                    ->last();
                $this->lastOverBowlerMemberId = $prevOverBall?->bowler_member_id;
            } else {
                $this->lastOverBowlerMemberId = null;
            }

            // Reopen match if it was in innings_break, pending_confirmation, or completed
            if (in_array($this->match->status, [
                LocalMatch::STATUS_INNINGS_BREAK,
                LocalMatch::STATUS_COMPLETED,
                'pending_confirmation',
                'disputed',
            ], true)) {
                $this->match->update([
                    'status' => LocalMatch::STATUS_LIVE,
                    'ended_at' => null,
                    'winner_team_id' => null,
                    'margin_type' => null,
                    'margin_value' => null,
                    'balls_remaining' => null,
                    'result_text' => null,
                    'captain_a_confirmed_at' => null,
                    'captain_b_confirmed_at' => null,
                    'disputed_by_user_id' => null,
                    'dispute_reason' => null,
                    'disputed_at' => null,
                    'stats_applied_at' => null,
                ]);
            }

            LocalMatchEdit::create([
                'local_match_id' => $this->match->id,
                'edited_by_user_id' => Auth::id(),
                'edit_note' => mb_substr($auditNote, 0, 500),
                'created_at' => now(),
            ]);

            if ($this->match->tournament_id) {
                \App\Models\LocalMatchAuditLog::create([
                    'local_match_id' => $this->match->id,
                    'user_id' => Auth::id(),
                    'role' => $this->resolveAuditRole(),
                    'action' => 'ball_undo',
                    'before_payload' => [
                        'ball_id' => $lastBall->id,
                        'ball_number' => $lastBall->ball_number,
                        'runs' => (int) $lastBall->runs,
                        'extras' => (int) $lastBall->extras,
                        'is_wicket' => (bool) $lastBall->is_wicket,
                    ],
                    'after_payload' => [
                        'total_runs' => $recalculatedRuns,
                        'wickets' => $recalculatedWickets,
                        'legal_balls' => $recalculatedLegalBalls,
                    ],
                    'reason' => mb_substr($auditNote, 0, 255),
                    'created_at' => now(),
                ]);
            }
        });

        $this->showBowlerModal = false;
        $this->match->refresh();
        $this->loadInnings();
        if ($this->match->tournament_id) {
            $tournament = \App\Models\LocalTournament::find($this->match->tournament_id);
            if ($tournament) {
                app(\App\Services\LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);
            }
        }
        app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match->fresh());
        session()->flash('success', 'Last ball undone and innings recalculated.');
    }

    public function openEndMatchModal(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->endMatchStatus = 'finished';
        $this->endMatchReason = '';
        $this->showEndMatchModal = true;
    }

    public function confirmEndMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if ($this->inning && in_array($this->endMatchStatus, ['finished', 'tied', 'draw'], true)) {
            $this->inning->update(['status' => 'completed']);
        }

        if ($this->endMatchStatus === 'finished') {
            $this->finalizeMatch();
            $this->showEndMatchModal = false;
            $this->selectedMomMemberId = $this->match->man_of_match_member_id;
            $this->showMomModal = true;
            return;
        }

        if ($this->endMatchStatus === 'tied') {
            $this->match->update([
                'status' => LocalMatch::STATUS_COMPLETED,
                'winner_team_id' => null,
                'result_text' => 'Match Tied',
                'ended_at' => now(),
            ]);
            app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match->fresh());
            $this->showEndMatchModal = false;
            $this->selectedMomMemberId = $this->match->man_of_match_member_id;
            $this->showMomModal = true;
            session()->flash('success', 'Match marked as Tied.');
            return;
        }

        if ($this->endMatchStatus === 'draw') {
            $this->match->update([
                'status' => LocalMatch::STATUS_COMPLETED,
                'winner_team_id' => null,
                'result_text' => 'Match Drawn',
                'ended_at' => now(),
            ]);
            app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match->fresh());
            $this->showEndMatchModal = false;
            $this->selectedMomMemberId = $this->match->man_of_match_member_id;
            $this->showMomModal = true;
            session()->flash('success', 'Match marked as Drawn.');
            return;
        }

        if ($this->endMatchStatus === 'cancelled') {
            $reason = trim($this->endMatchReason) ?: 'Match cancelled by scorer';
            $this->match->update([
                'status' => LocalMatch::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'cancelled_by_user_id' => Auth::id(),
                'cancelled_at' => now(),
                'result_text' => 'Match Cancelled',
                'ended_at' => now(),
            ]);
            app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match->fresh());
            $this->showEndMatchModal = false;
            session()->flash('success', 'Match marked as Cancelled.');
            return;
        }
    }

    public function openMomModal(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->selectedMomMemberId = $this->match->man_of_match_member_id;
        $this->showMomModal = true;
    }

    public function saveManOfTheMatch(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }

        if (! $this->selectedMomMemberId) {
            session()->flash('error', 'Please select a player for Man of the Match.');
            return;
        }

        $member = LocalTeamMember::with('user')->find($this->selectedMomMemberId);
        if (! $member || ! in_array((int) $member->local_team_id, [(int) $this->match->team_a_id, (int) $this->match->team_b_id], true)) {
            session()->flash('error', 'Selected player must belong to one of the two teams.');
            return;
        }

        $this->match->update([
            'man_of_match_member_id' => $member->id,
            'man_of_match_user_id' => $member->user_id,
            'man_of_the_match_player_id' => $member->user_id,
        ]);

        $this->match->refresh();
        $this->showMomModal = false;
        app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match);
        session()->flash('success', "Man of the Match declared: {$this->formatMemberName($member)}.");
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

        if ($this->match->tournament_id && $this->match->status === LocalMatch::STATUS_COMPLETED && ! ($this->match->is_edit_unlocked ?? false)) {
            session()->flash('error', 'Completed tournament match is locked. Only the Tournament Organiser can unlock it.');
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
            $before = [
                'total_runs' => (int) $this->inning->total_runs,
                'wickets' => (int) $this->inning->wickets,
                'legal_balls' => (int) $this->inning->legal_balls,
            ];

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

            if ($this->match->tournament_id) {
                \App\Models\LocalMatchAuditLog::create([
                    'local_match_id' => $this->match->id,
                    'user_id' => Auth::id(),
                    'role' => $this->resolveAuditRole(),
                    'action' => 'ball_edit',
                    'before_payload' => $before,
                    'after_payload' => [
                        'total_runs' => max(0, $this->editTotalRuns),
                        'wickets' => max(0, $this->editWickets),
                        'legal_balls' => max(0, $this->editLegalBalls),
                    ],
                    'reason' => trim($this->editNote),
                    'created_at' => now(),
                ]);
            }
        });

        $this->showPostEditModal = false;
        $this->inning->refresh();
        if ($this->match->status === LocalMatch::STATUS_COMPLETED) {
            $this->match = app(LocalMatchScorecardService::class)->calculateAndStoreResult($this->match, false);
        } elseif ($this->match->tournament_id) {
            $tournament = \App\Models\LocalTournament::find($this->match->tournament_id);
            if ($tournament) {
                app(\App\Services\LocalCricketNrrService::class)->recalculateTournamentStandings($tournament);
            }
        }
        app(\App\Services\OverlaySnapshotPublisher::class)->publish($this->match->fresh());
        session()->flash('success', 'Scorecard correction saved & audited.');
    }

    public function openStreamModal(): void
    {
        $publisher = app(\App\Services\OverlaySnapshotPublisher::class);
        $token = $publisher->ensureToken($this->match);
        $this->overlayUrl = route('overlay.match.show', [
            'match' => $this->match->id,
            'token' => $token,
            'theme' => $this->overlayTheme,
        ]);
        $this->canRotateOverlayToken = $this->resolveAuditRole() === 'organiser';
        $this->showStreamModal = true;
    }

    public function updatedOverlayTheme(): void
    {
        if (! array_key_exists($this->overlayTheme, \App\Http\Controllers\LocalMatchOverlayController::THEMES)) {
            $this->overlayTheme = 'daylight';
        }
        $publisher = app(\App\Services\OverlaySnapshotPublisher::class);
        $token = $publisher->ensureToken($this->match);
        $this->overlayUrl = route('overlay.match.show', [
            'match' => $this->match->id,
            'token' => $token,
            'theme' => $this->overlayTheme,
        ]);
    }

    public function regenerateOverlayToken(): void
    {
        if ($this->resolveAuditRole() !== 'organiser') {
            abort(403, 'Only the organiser can regenerate the overlay token.');
        }

        $publisher = app(\App\Services\OverlaySnapshotPublisher::class);
        $token = $publisher->rotateToken($this->match);
        $this->match->refresh();
        $this->overlayUrl = route('overlay.match.show', [
            'match' => $this->match->id,
            'token' => $token,
            'theme' => $this->overlayTheme,
        ]);
        session()->flash('success', 'Overlay token rotated. Previous URL is now revoked.');
    }

    private function resolveAuditRole(): string
    {
        $userId = (int) Auth::id();
        if ($this->match->tournament_id) {
            $tournament = \App\Models\LocalTournament::find($this->match->tournament_id);
            if ($tournament && (int) $tournament->organizer_id === $userId) {
                return 'organiser';
            }
        } elseif ((int) $this->match->organizer_id === $userId) {
            return 'organiser';
        }

        return 'scorer';
    }

    private function isMemberDismissedInCurrentInnings(int $memberId): bool
    {
        if (! $this->inning) {
            return false;
        }

        return LocalBall::where('innings_id', $this->inning->id)
            ->where('is_wicket', true)
            ->where('dismissed_member_id', $memberId)
            ->exists();
    }

    private function isMemberAllowedForTeam(int $memberId, int $teamId): bool
    {
        $lockedIds = app(LocalMatchScorecardService::class)->lockedPlayingSquadIds($this->match, $teamId);
        if ($lockedIds !== null) {
            return in_array($memberId, $lockedIds, true);
        }

        return LocalTeamMember::where('id', $memberId)
            ->where('local_team_id', $teamId)
            ->where('status', 'active')
            ->exists();
    }

    private function formatMemberName(LocalTeamMember $member): string
    {
        return $member->player_name ?: ($member->user?->name ?? 'Player');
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

    public function openBallNoteModal(?int $ballId = null): void
    {
        $user = Auth::user();
        $noteService = app(LocalCricketNoteService::class);

        if (! $user || ! $noteService->canManageNotes($user, $this->match)) {
            session()->flash('error', $noteService->isEditingLocked($this->match)
                ? 'Result is confirmed. Ball notes are locked.'
                : 'Only the active scorer or match organiser can add or edit ball notes.');
            return;
        }

        $ball = $ballId
            ? LocalBall::where('local_match_id', $this->match->id)->find($ballId)
            : ($this->inning
                ? LocalBall::where('local_match_id', $this->match->id)->where('innings_id', $this->inning->id)->orderByDesc('ball_number')->first()
                : LocalBall::where('local_match_id', $this->match->id)->orderByDesc('id')->first());

        if (! $ball) {
            session()->flash('error', 'No ball found to attach a note.');
            return;
        }

        $this->resetValidation(['noteText']);
        $this->noteBallId = $ball->id;
        $this->noteBallSummary = $ball->over_number . '.' . $ball->ball_in_over . ' • ' . LocalCricketNoteService::cleanDisplayText($ball->commentary);
        $this->noteText = (string) ($ball->scorer_note ?? '');
        $this->noteHasExisting = trim($this->noteText) !== '';
        $this->noteQuickChips = $noteService->quickChipsForBall($ball);
        $this->showBallNoteModal = true;
    }

    public function selectNoteChip(string $chip): void
    {
        $this->noteText = mb_substr(trim($chip), 0, LocalCricketNoteService::MAX_BALL_NOTE_LENGTH);
    }

    public function saveBallNote(): void
    {
        $user = Auth::user();
        if (! $user || ! $this->noteBallId) {
            abort(403);
        }

        $ball = LocalBall::where('local_match_id', $this->match->id)->findOrFail($this->noteBallId);
        app(LocalCricketNoteService::class)->saveBallNote($this->match, $ball, $user, $this->noteText, true);

        $this->showBallNoteModal = false;
        $this->noteBallId = null;
        $this->noteText = '';
        $this->noteHasExisting = false;
        session()->flash('success', 'Ball note saved.');
    }

    public function deleteBallNote(): void
    {
        $user = Auth::user();
        if (! $user || ! $this->noteBallId) {
            abort(403);
        }

        $ball = LocalBall::where('local_match_id', $this->match->id)->findOrFail($this->noteBallId);
        app(LocalCricketNoteService::class)->deleteBallNote($this->match, $ball, $user, true);

        $this->showBallNoteModal = false;
        $this->noteBallId = null;
        $this->noteText = '';
        $this->noteHasExisting = false;
        session()->flash('success', 'Ball note deleted.');
    }

    public function openMatchUpdateModal(?int $updateId = null): void
    {
        $user = Auth::user();
        $noteService = app(LocalCricketNoteService::class);

        if (! $user || ! $noteService->canManageNotes($user, $this->match)) {
            session()->flash('error', $noteService->isEditingLocked($this->match)
                ? 'Result is confirmed. Match updates are locked.'
                : 'Only the active scorer or match organiser can add match updates.');
            return;
        }

        $this->resetValidation(['matchUpdateType', 'matchUpdateMessage']);
        $this->showMoreSheet = false;

        if ($updateId) {
            $update = LocalMatchUpdate::where('local_match_id', $this->match->id)->findOrFail($updateId);
            $this->editingMatchUpdateId = $update->id;
            $this->matchUpdateType = $update->type;
            $this->matchUpdateMessage = (string) ($update->message ?? '');
        } else {
            $this->editingMatchUpdateId = null;
            $this->matchUpdateType = 'rain_delay';
            $this->matchUpdateMessage = '';
        }

        $this->showMatchUpdateModal = true;
    }

    public function saveMatchUpdate(): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        app(LocalCricketNoteService::class)->saveMatchUpdate(
            $this->match,
            $user,
            $this->matchUpdateType,
            $this->matchUpdateMessage,
            $this->editingMatchUpdateId,
            true
        );

        $this->showMatchUpdateModal = false;
        $this->editingMatchUpdateId = null;
        $this->matchUpdateMessage = '';
        session()->flash('success', 'Match update saved.');
    }

    public function deleteMatchUpdate(int $updateId): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $update = LocalMatchUpdate::where('local_match_id', $this->match->id)->findOrFail($updateId);
        app(LocalCricketNoteService::class)->deleteMatchUpdate($this->match, $update, $user, true);

        session()->flash('success', 'Match update deleted.');
    }

    public function openTimingModal(string $form = ''): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->timingError = '';
        $this->timingForm = $form;
        $this->showTimingSheet = true;
        $this->showMoreSheet = false;
    }

    private function runTiming(callable $callback, string $success): void
    {
        $this->timingError = '';
        try {
            $callback(app(\App\Services\MatchTimingService::class));
            $this->match->refresh();
            $this->showTimingSheet = false;
            $this->timingForm = '';
            session()->flash('success', $success);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->timingError = collect($e->errors())->flatten()->first() ?: 'Please check the form.';
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            $this->timingError = 'You are not allowed to do this action.';
        } catch (\Throwable $e) {
            report($e);
            $this->timingError = 'Something went wrong. Please try again.';
        }
    }

    public function saveTimingDelayUpdate(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->runTiming(fn ($s) => $s->recordDelayUpdate($this->match, Auth::user(), [
            'delay_reason' => $this->timingReason,
            'delay_note' => $this->timingNote,
            'expected_next_update_at' => $this->timingExpectedUpdate ?: null,
        ]), 'Delay update saved.');
        $this->timingNote = '';
        $this->timingExpectedUpdate = '';
    }

    public function interruptPlay(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->runTiming(fn ($s) => $s->interruptMatch($this->match, Auth::user(), $this->timingReason, $this->timingNote, $this->timingExpectedUpdate ?: null), 'Play interrupted.');
        $this->timingNote = '';
        $this->timingExpectedUpdate = '';
    }

    public function resumePlay(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->runTiming(fn ($s) => $s->resumeMatch($this->match, Auth::user()), 'Play resumed.');
    }

    public function saveReducedOvers(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->runTiming(fn ($s) => $s->reduceOvers($this->match, Auth::user(), $this->timingNewOvers, $this->timingNote), 'Overs reduced.');
        $this->timingNewOvers = '';
        $this->timingNote = '';
    }

    public function saveRevisedTarget(): void
    {
        if (! $this->ensureActiveScorer()) {
            return;
        }
        $this->runTiming(fn ($s) => $s->setRevisedTarget($this->match, Auth::user(), (int) $this->timingTargetRuns, $this->timingTargetReason), 'Revised target set.');
        $this->timingTargetRuns = '';
        $this->timingTargetReason = '';
    }

    public function render()
    {
        $this->match->load('scorers.user');
        $activeScorer = $this->match->scorers->firstWhere('is_active', true);
        $isActive = $activeScorer && (int) $activeScorer->user_id === (int) Auth::id();

        if ($this->match->status === LocalMatch::STATUS_INNINGS_BREAK || ! $this->inning) {
            [$battingTeamId, $bowlingTeamId] = $this->resolveNextInningsTeams();
        } else {
            $battingTeamId = $this->inning->batting_team_id;
            $bowlingTeamId = $this->inning->bowling_team_id;
        }

        $scorecardService = app(LocalMatchScorecardService::class);
        $lockedBattingIds = $scorecardService->lockedPlayingSquadIds($this->match, (int) $battingTeamId);
        $lockedBowlingIds = $scorecardService->lockedPlayingSquadIds($this->match, (int) $bowlingTeamId);

        $battingSquad = LocalTeamMember::with('user')
            ->where('local_team_id', $battingTeamId)
            ->where('status', 'active')
            ->when($lockedBattingIds !== null, fn ($q) => $q->whereIn('id', $lockedBattingIds))
            ->orderBy('player_name')
            ->get();

        $bowlingSquad = LocalTeamMember::with('user')
            ->where('local_team_id', $bowlingTeamId)
            ->where('status', 'active')
            ->when($lockedBowlingIds !== null, fn ($q) => $q->whereIn('id', $lockedBowlingIds))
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

        $strikerMember = $this->strikerMemberId ? $battingSquad->firstWhere('id', $this->strikerMemberId) : null;
        $nonStrikerMember = $this->nonStrikerMemberId ? $battingSquad->firstWhere('id', $this->nonStrikerMemberId) : null;
        $bowlerMember = $this->bowlerMemberId ? $bowlingSquad->firstWhere('id', $this->bowlerMemberId) : null;

        $canManageNotes = Auth::check() && app(LocalCricketNoteService::class)->canManageNotes(Auth::user(), $this->match);
        $lastBall = $recentBalls->first();

        $dismissedMemberIds = $this->inning
            ? LocalBall::where('innings_id', $this->inning->id)
                ->where('is_wicket', true)
                ->whereNotNull('dismissed_member_id')
                ->pluck('dismissed_member_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all()
            : [];

        $requiredPlayers = max(1, (int) ($this->match->challenge?->players_per_side ?: $this->match->players_per_side ?: 11));
        $needsSetup = ! $this->inning && in_array($this->match->status, ['scheduled', 'live'], true);
        $needsPlayers = (bool) ($this->inning && (! $this->strikerMemberId || ! $this->nonStrikerMemberId || ! $this->bowlerMemberId));

        return view('livewire.pages.local-match-score', [
            'activeScorer' => $activeScorer,
            'isActive' => $isActive,
            'dismissedMemberIds' => $dismissedMemberIds,
            'needsSetup' => $needsSetup,
            'needsPlayers' => $needsPlayers,
            'requiredPlayers' => $requiredPlayers,
            'battingSquad' => $battingSquad,
            'bowlingSquad' => $bowlingSquad,
            'recentBalls' => $recentBalls,
            'lastBall' => $lastBall,
            'canManageNotes' => $canManageNotes,
            'currentOverBalls' => $currentOverBalls,
            'crr' => $crr,
            'runsNeeded' => $runsNeeded,
            'ballsRemaining' => $ballsRemaining,
            'rrr' => $rrr,
            'scorerNames' => $scorerNames,
            'ballsCount' => $ballsCount,
            'strikerVerified' => (bool) ($strikerMember && $strikerMember->user_id && $strikerMember->is_verified),
            'nonStrikerVerified' => (bool) ($nonStrikerMember && $nonStrikerMember->user_id && $nonStrikerMember->is_verified),
            'bowlerVerified' => (bool) ($bowlerMember && $bowlerMember->user_id && $bowlerMember->is_verified),
        ]);
    }
}
