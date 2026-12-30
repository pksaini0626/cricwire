<?php

namespace App\Livewire\Pages;

use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\TeamChallengeSquad;
use App\Services\TeamChallengeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Challenge Details | CricWire Local Cricket')]
class LocalChallengeShow extends Component
{
    public TeamChallenge $challenge;

    // Accept / Counter / Interest shared contact fields
    public string $actionContactName = '';
    public string $actionContactNumber = '';
    public string $actionMessage = '';

    // Counter / Interest proposed terms
    public bool $showCounterForm = false;
    public string $counterDate = '';
    public string $counterTime = '';
    public ?int $counterOvers = null;
    public int $counterPlayersPerSide = 11;
    public string $counterBallType = 'leather';
    public string $counterGroundChoice = 'we_need_ground';
    public string $counterGroundName = '';
    public string $counterGroundAddress = '';
    public string $counterMatchFee = '';
    public string $counterAward = '';

    // Open interest team selection
    public ?int $interestTeamId = null;

    // Cancel
    public bool $showCancelForm = false;
    public string $cancelReason = '';

    // Final squad selection
    /** @var array<int, int> */
    public array $finalPlayingIds = [];
    /** @var array<int, int> */
    public array $finalExtraIds = [];

    public function mount(TeamChallenge $challenge): void
    {
        $this->challenge = $challenge->load(['challengerTeam.members', 'opponentTeam.members', 'createdBy', 'responses.respondingTeam']);

        if (
            $this->challenge->mode === TeamChallenge::MODE_OPEN
            && $this->challenge->status === TeamChallenge::STATUS_OPEN
            && $this->challenge->isExpired()
        ) {
            $this->challenge->update(['status' => TeamChallenge::STATUS_EXPIRED]);
            $this->challenge->refresh();
        }

        Gate::authorize('view', $this->challenge);

        $user = Auth::user();
        $this->actionContactName = (string) ($user?->name ?? '');
        $this->actionContactNumber = (string) ($user?->whatsapp_number ?? $user?->phone ?? '');

        $this->counterDate = $this->challenge->match_date?->format('Y-m-d') ?? '';
        $this->counterTime = (string) $this->challenge->start_time;
        $this->counterOvers = $this->challenge->overs;
        $this->counterPlayersPerSide = (int) $this->challenge->players_per_side;
        $this->counterBallType = (string) $this->challenge->ball_type;
        $this->counterGroundChoice = (string) $this->challenge->ground_choice;
        $this->counterGroundName = (string) ($this->challenge->ground_name ?? '');
        $this->counterGroundAddress = (string) ($this->challenge->ground_address ?? '');
        $this->counterMatchFee = (string) ($this->challenge->match_fee ?? '');
        $this->counterAward = (string) ($this->challenge->prize ?? '');

        $myLedTeams = $this->getMyLedTeams();
        $requestedTeamId = (int) request()->query('team_id', 0);
        if ($requestedTeamId > 0 && $myLedTeams->contains('id', $requestedTeamId)) {
            $this->interestTeamId = $requestedTeamId;
        } elseif ($myLedTeams->isNotEmpty()) {
            $this->interestTeamId = $myLedTeams->first()->id;
        }

        $this->loadFinalSquadSelection();
    }

    private function loadFinalSquadSelection(): void
    {
        $myTeam = $this->getMyMatchTeam();
        if (!$myTeam) {
            return;
        }

        $final = $this->challenge->squads()
            ->where('local_team_id', $myTeam->id)
            ->where('selection_type', TeamChallengeSquad::TYPE_FINAL)
            ->get();

        if ($final->isNotEmpty()) {
            $this->finalPlayingIds = $final->where('is_extra', false)->pluck('local_team_member_id')->all();
            $this->finalExtraIds = $final->where('is_extra', true)->pluck('local_team_member_id')->all();
        } else {
            // Preselect tentative squad if any
            $tentative = $this->challenge->squads()
                ->where('local_team_id', $myTeam->id)
                ->where('selection_type', TeamChallengeSquad::TYPE_TENTATIVE)
                ->get();
            $this->finalPlayingIds = $tentative->where('is_extra', false)->pluck('local_team_member_id')->all();
            $this->finalExtraIds = $tentative->where('is_extra', true)->pluck('local_team_member_id')->all();
        }

        // Auto-select & lock Captain and Vice-Captain in Playing Squad
        foreach ($this->getLockedLeaderMemberIds($myTeam) as $leaderMemberId) {
            if (!in_array($leaderMemberId, $this->finalPlayingIds, true)) {
                $this->finalPlayingIds[] = $leaderMemberId;
            }
            $this->finalExtraIds = array_values(array_diff($this->finalExtraIds, [$leaderMemberId]));
        }
    }

    private function getLockedLeaderMemberIds(LocalTeam $team): array
    {
        $leaderUserIds = array_filter([
            $team->captain_user_id ? (int) $team->captain_user_id : null,
            $team->vice_captain_user_id ? (int) $team->vice_captain_user_id : null,
        ]);

        if (empty($leaderUserIds)) {
            return [];
        }

        return $team->members
            ->whereIn('user_id', $leaderUserIds)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function approveCaptain(TeamChallengeService $service): void
    {
        $this->challenge = $service->approveCaptainChallenge($this->challenge, Auth::user());
        session()->flash('challenge_status', 'Challenge approved and sent!');
    }

    public function rejectCaptain(TeamChallengeService $service): void
    {
        $this->challenge = $service->rejectCaptainChallenge($this->challenge, Auth::user());
        session()->flash('challenge_status', 'Challenge request rejected.');
    }

    public function acceptDirect(TeamChallengeService $service): void
    {
        $this->validate([
            'actionContactName' => ['required', 'string', 'max:100'],
            'actionContactNumber' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
        ]);

        $this->challenge = $service->acceptDirectChallenge(
            $this->challenge,
            Auth::user(),
            $this->actionContactName,
            $this->actionContactNumber
        );
        session()->flash('challenge_status', 'Challenge accepted! Match is now in Upcoming.');
    }

    public function declineDirect(TeamChallengeService $service): void
    {
        $this->challenge = $service->declineDirectChallenge($this->challenge, Auth::user());
        session()->flash('challenge_status', 'Challenge declined.');
    }

    public function sendCounter(TeamChallengeService $service): void
    {
        $this->validate([
            'actionContactName' => ['required', 'string', 'max:100'],
            'actionContactNumber' => ['required', 'regex:/^[0-9+\-\s]{10,15}$/'],
            'counterDate' => ['required', 'date', 'after_or_equal:today'],
            'counterTime' => ['required'],
            'counterMatchFee' => ['nullable', 'string', 'max:100'],
            'counterAward' => ['nullable', 'string', 'max:150'],
        ]);

        $myTeam = $this->getMyMatchTeam();
        if (!$myTeam) {
            return;
        }

        $service->sendCounter(
            $this->challenge,
            $myTeam,
            Auth::user(),
            [
                'match_date' => $this->counterDate,
                'start_time' => $this->counterTime,
                'overs' => $this->counterOvers,
                'players_per_side' => $this->counterPlayersPerSide,
                'ball_type' => $this->counterBallType,
                'ground_choice' => $this->counterGroundChoice,
                'ground_name' => $this->counterGroundName,
                'ground_address' => $this->counterGroundAddress,
                'match_fee' => $this->counterMatchFee !== '' ? $this->counterMatchFee : null,
                'prize' => $this->counterAward !== '' ? $this->counterAward : null,
            ],
            $this->actionContactName,
            $this->actionContactNumber,
            $this->actionMessage
        );

        $this->challenge->refresh();
        $this->showCounterForm = false;
        session()->flash('challenge_status', 'Counter proposal sent! Contact numbers are now shared with leadership.');
    }

    public function acceptCounter(int $responseId, TeamChallengeService $service): void
    {
        $counter = TeamChallengeResponse::findOrFail($responseId);
        $this->challenge = $service->acceptCounter($this->challenge, $counter, Auth::user());
        session()->flash('challenge_status', 'Counter proposal accepted! Match is now in Upcoming.');
    }

    public function challengeAsGuest(): void
    {
        $targetPath = route('local-cricket.challenges.show', $this->challenge->id, false);
        session(['local_cricket_intended_url' => $targetPath]);

        $this->redirect(route('google.redirect', ['intended' => route('local-cricket.challenges.show', $this->challenge->id)]));
    }

    public function goToCreateTeamForChallenge(): void
    {
        $targetPath = route('local-cricket.challenges.show', $this->challenge->id, false);
        session(['local_cricket_intended_url' => $targetPath]);

        $this->redirect(route('local-cricket.teams.create', ['return_to' => $targetPath]), navigate: true);
    }

    public function submitInterest(TeamChallengeService $service): void
    {
        abort_unless(Auth::check(), 403);
        $this->validate([
            'interestTeamId' => ['required', 'integer', 'exists:local_teams,id'],
            'actionContactName' => ['required', 'string', 'max:100'],
            'actionContactNumber' => ['nullable', 'regex:/^[0-9+\-\s]{10,15}$/'],
        ]);

        $team = LocalTeam::findOrFail($this->interestTeamId);

        try {
            $service->submitOpenInterest(
                $this->challenge,
                $team,
                Auth::user(),
                [
                    'match_date' => $this->counterDate,
                    'start_time' => $this->counterTime,
                    'overs' => $this->counterOvers,
                    'players_per_side' => $this->counterPlayersPerSide,
                    'ball_type' => $this->counterBallType,
                    'ground_choice' => $this->counterGroundChoice,
                ],
                $this->actionContactName,
                trim($this->actionContactNumber) !== '' ? trim($this->actionContactNumber) : '',
                $this->actionMessage
            );

            $this->challenge->refresh();
            session()->flash('challenge_status', 'Challenge sent! The Open Match host has been notified.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Could not send challenge.';
            session()->flash('challenge_error', $firstMessage);
        }
    }

    public function selectInterest(int $responseId, TeamChallengeService $service): void
    {
        abort_unless(Auth::check(), 403);
        $interest = TeamChallengeResponse::findOrFail($responseId);
        $this->challenge = $service->selectOpenInterest($this->challenge, $interest, Auth::user());
        session()->flash('challenge_status', 'Opponent selected! Match is now in Upcoming.');
    }

    public function declineInterest(int $responseId, TeamChallengeService $service): void
    {
        abort_unless(Auth::check(), 403);
        $interest = TeamChallengeResponse::findOrFail($responseId);
        $service->declineOpenInterest($this->challenge, $interest, Auth::user());
        $this->challenge->refresh();
    }

    public function withdrawInterest(int $responseId, TeamChallengeService $service): void
    {
        $interest = TeamChallengeResponse::findOrFail($responseId);
        $service->withdrawOpenInterest($this->challenge, $interest, Auth::user());
        $this->challenge->refresh();
    }

    public function cancelChallenge(TeamChallengeService $service): void
    {
        Gate::authorize('cancel', $this->challenge);
        $this->challenge = $service->cancelChallenge($this->challenge, Auth::user(), $this->cancelReason);
        $this->showCancelForm = false;
        session()->flash('challenge_status', 'Challenge cancelled.');
    }

    public function toggleFinalPlayer(int $memberId): void
    {
        $myTeam = $this->getMyMatchTeam();
        if ($myTeam && in_array($memberId, $this->getLockedLeaderMemberIds($myTeam), true)) {
            return;
        }

        if (in_array($memberId, $this->finalPlayingIds, true)) {
            $this->finalPlayingIds = array_values(array_diff($this->finalPlayingIds, [$memberId]));
            return;
        }

        if (count($this->finalPlayingIds) < $this->challenge->players_per_side) {
            $this->finalPlayingIds[] = $memberId;
            $this->finalExtraIds = array_values(array_diff($this->finalExtraIds, [$memberId]));
        } elseif (count($this->finalExtraIds) < 2 && !in_array($memberId, $this->finalExtraIds, true)) {
            $this->finalExtraIds[] = $memberId;
        }
    }

    public function lockFinalSquad(TeamChallengeService $service, ?array $playingIds = null, ?array $extraIds = null): void
    {
        $myTeam = $this->getMyMatchTeam();
        if (!$myTeam) {
            return;
        }

        if ($playingIds !== null) {
            $this->finalPlayingIds = array_values(array_unique(array_map('intval', $playingIds)));
        }
        if ($extraIds !== null) {
            $this->finalExtraIds = array_values(array_unique(array_map('intval', $extraIds)));
        }

        $lockedIds = $this->getLockedLeaderMemberIds($myTeam);
        foreach ($lockedIds as $leaderId) {
            if (!in_array($leaderId, $this->finalPlayingIds, true)) {
                $this->finalPlayingIds[] = $leaderId;
            }
            $this->finalExtraIds = array_values(array_diff($this->finalExtraIds, [$leaderId]));
        }

        $service->lockFinalSquad($this->challenge, $myTeam, Auth::user(), $this->finalPlayingIds, $this->finalExtraIds);
        $this->challenge->refresh();
        session()->flash('challenge_status', 'Final squad locked!');
    }

    public function unlockFinalSquad(TeamChallengeService $service): void
    {
        $myTeam = $this->getMyMatchTeam();
        if (!$myTeam) {
            return;
        }

        $service->unlockFinalSquad($this->challenge, $myTeam, Auth::user());
        $this->challenge->refresh();
        session()->flash('challenge_status', 'Final squad unlocked for editing.');
    }

    private function getMyMatchTeam(): ?LocalTeam
    {
        $user = Auth::user();
        if (TeamChallenge::isLeadership($this->challenge->challengerTeam, $user)) {
            return $this->challenge->challengerTeam;
        }
        if ($this->challenge->opponentTeam && TeamChallenge::isLeadership($this->challenge->opponentTeam, $user)) {
            return $this->challenge->opponentTeam;
        }
        return null;
    }

    private function getMyLedTeams()
    {
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return TeamChallenge::eligibleTeamsForUser($user)
            ->reject(fn (LocalTeam $team) => (int) $team->id === (int) $this->challenge->challenger_team_id)
            ->values();
    }

    public function render()
    {
        $user = Auth::user();
        $canViewContacts = $this->challenge->canViewContacts($user);
        $isChallengerLeader = TeamChallenge::isLeadership($this->challenge->challengerTeam, $user);
        $isOpponentLeader = $this->challenge->opponentTeam && TeamChallenge::isLeadership($this->challenge->opponentTeam, $user);
        $myTeam = $this->getMyMatchTeam();

        return view('livewire.pages.local-challenge-show', [
            'canViewContacts' => $canViewContacts,
            'isChallengerLeader' => $isChallengerLeader,
            'isOpponentLeader' => $isOpponentLeader,
            'myTeam' => $myTeam,
            'lockedLeaderIds' => $myTeam ? $this->getLockedLeaderMemberIds($myTeam) : [],
            'myLedTeams' => $this->getMyLedTeams(),
            'ballTypes' => LocalTournament::BALL_TYPES,
            'groundChoices' => TeamChallenge::GROUND_CHOICES,
        ]);
    }
}
