<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Services\TeamChallengeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('My Challenges | CricWire Local Cricket')]
class LocalMyChallenges extends Component
{
    public string $tab = 'open_matches';
    public string $cancelReason = '';
    public ?int $cancellingChallengeId = null;

    // Open Match cancel modal
    public ?int $cancellingOpenMatchId = null;
    public string $openMatchCancelReason = '';

    public function mount(): void
    {
        $requestedTab = request()->query('tab');
        if (is_string($requestedTab) && in_array($requestedTab, ['open_matches', 'inbox', 'sent', 'accepted', 'history'], true)) {
            $this->tab = $requestedTab;
        } else {
            $this->tab = 'inbox';
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['open_matches', 'inbox', 'sent', 'accepted', 'history'], true)) {
            $this->tab = $tab;
        }
    }

    public function approveProposal(int $challengeId, TeamChallengeService $service): void
    {
        $challenge = TeamChallenge::findOrFail($challengeId);
        $service->approveCaptainChallenge($challenge, Auth::user());
        session()->flash('challenge_status', 'Proposal approved and sent.');
    }

    public function rejectProposal(int $challengeId, TeamChallengeService $service): void
    {
        $challenge = TeamChallenge::findOrFail($challengeId);
        $service->rejectCaptainChallenge($challenge, Auth::user());
        session()->flash('challenge_status', 'Proposal rejected.');
    }

    public function acceptChallenge(int $challengeId, TeamChallengeService $service): void
    {
        $user = Auth::user();
        $contactName = trim((string) ($user->name ?? ''));
        $contactNumber = trim((string) ($user->whatsapp_number ?: $user->phone ?: ''));

        if ($contactNumber === '') {
            session()->flash('challenge_error', 'Please add your mobile number on the challenge page before accepting.');
            $this->redirect(route('local-cricket.challenges.show', $challengeId), navigate: true);
            return;
        }

        try {
            $challenge = TeamChallenge::findOrFail($challengeId);
            $service->acceptDirectChallenge($challenge, $user, $contactName ?: 'Captain', $contactNumber);
            session()->flash('challenge_status', 'Challenge accepted! Match is ready in Accepted tab.');
            $this->tab = 'accepted';
        } catch (ValidationException $e) {
            session()->flash('challenge_error', collect($e->errors())->flatten()->first() ?? 'Could not accept challenge.');
        }
    }

    public function declineChallenge(int $challengeId, TeamChallengeService $service): void
    {
        try {
            $challenge = TeamChallenge::findOrFail($challengeId);
            $service->declineDirectChallenge($challenge, Auth::user());
            session()->flash('challenge_status', 'Challenge declined.');
        } catch (ValidationException $e) {
            session()->flash('challenge_error', collect($e->errors())->flatten()->first() ?? 'Could not decline challenge.');
        }
    }

    public function startCancel(int $challengeId): void
    {
        $this->cancellingChallengeId = $challengeId;
        $this->cancelReason = '';
    }

    public function confirmCancel(TeamChallengeService $service): void
    {
        if (! $this->cancellingChallengeId) {
            return;
        }

        $challenge = TeamChallenge::findOrFail($this->cancellingChallengeId);
        $service->cancelChallenge($challenge, Auth::user(), $this->cancelReason ?: null);
        $this->cancellingChallengeId = null;
        $this->cancelReason = '';
        session()->flash('challenge_status', 'Challenge cancelled.');
    }

    public function startCancelOpenMatch(int $challengeId): void
    {
        $challenge = TeamChallenge::findOrFail($challengeId);
        abort_unless(
            $challenge->mode === TeamChallenge::MODE_OPEN && (int) $challenge->created_by_user_id === (int) Auth::id(),
            403
        );

        $this->cancellingOpenMatchId = $challengeId;
        $this->openMatchCancelReason = '';
    }

    public function closeCancelOpenMatchModal(): void
    {
        $this->cancellingOpenMatchId = null;
        $this->openMatchCancelReason = '';
    }

    public function confirmCancelOpenMatch(TeamChallengeService $service): void
    {
        if (! $this->cancellingOpenMatchId) {
            return;
        }

        $challenge = TeamChallenge::findOrFail($this->cancellingOpenMatchId);
        abort_unless(
            $challenge->mode === TeamChallenge::MODE_OPEN && (int) $challenge->created_by_user_id === (int) Auth::id(),
            403
        );

        try {
            $service->cancelOpenMatch($challenge, Auth::user(), $this->openMatchCancelReason ?: null);
            $this->closeCancelOpenMatchModal();
            session()->flash('challenge_status', 'Open Match cancelled.');
        } catch (ValidationException $e) {
            $this->closeCancelOpenMatchModal();
            session()->flash('challenge_error', collect($e->errors())->flatten()->first() ?? 'Could not cancel Open Match.');
        }
    }

    public function render()
    {
        $user = Auth::user();

        $myTeams = LocalTeam::query()
            ->where(function ($q) use ($user) {
                $q->where('created_by_user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('captain_user_id', $user->id)
                    ->orWhere('vice_captain_user_id', $user->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
            })
            ->get();

        $myTeamIds = $myTeams->pluck('id')->all();
        $ledTeamIds = $myTeams
            ->filter(fn (LocalTeam $team) => TeamChallenge::isLeadership($team, $user))
            ->pluck('id')
            ->all();

        // Inbox: incoming direct challenges, proposals needing captain approval, countered challenges
        $inboxChallenges = TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam', 'createdBy'])
            ->where(function ($q) use ($ledTeamIds) {
                $q->where(function ($sub) use ($ledTeamIds) {
                    $sub->whereIn('opponent_team_id', $ledTeamIds)
                        ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED]);
                })->orWhere(function ($sub) use ($ledTeamIds) {
                    $sub->whereIn('challenger_team_id', $ledTeamIds)
                        ->whereIn('status', [TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL, TeamChallenge::STATUS_COUNTERED]);
                });
            })
            ->orderByDesc('updated_at')
            ->get();

        // Sent: outgoing direct, open challenges by my teams, or proposals I submitted
        $sentChallenges = TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam', 'createdBy'])
            ->where(function ($q) use ($myTeamIds, $user) {
                $q->where(function ($sub) use ($myTeamIds) {
                    $sub->whereIn('challenger_team_id', $myTeamIds)
                        ->whereIn('status', [
                            TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL,
                            TeamChallenge::STATUS_PENDING,
                            TeamChallenge::STATUS_COUNTERED,
                            TeamChallenge::STATUS_OPEN,
                        ]);
                })->orWhere(function ($sub) use ($user) {
                    $sub->where('created_by_user_id', $user->id)
                        ->where('status', TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL);
                });
            })
            ->orderByDesc('created_at')
            ->get();

        // Accepted: upcoming confirmed matches
        $acceptedChallenges = TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->where('status', TeamChallenge::STATUS_ACCEPTED)
            ->where(function ($q) use ($myTeamIds) {
                $q->whereIn('challenger_team_id', $myTeamIds)
                    ->orWhereIn('opponent_team_id', $myTeamIds);
            })
            ->orderBy('match_date')
            ->get();

        $matchLinks = LocalMatch::query()
            ->where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->whereIn('source_id', $acceptedChallenges->pluck('id'))
            ->pluck('id', 'source_id');

        // History: closed challenges
        $historyChallenges = TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->whereIn('status', [
                TeamChallenge::STATUS_DECLINED,
                TeamChallenge::STATUS_REJECTED_BY_CAPTAIN,
                TeamChallenge::STATUS_CANCELLED,
                TeamChallenge::STATUS_EXPIRED,
            ])
            ->where(function ($q) use ($myTeamIds, $user) {
                $q->whereIn('challenger_team_id', $myTeamIds)
                    ->orWhereIn('opponent_team_id', $myTeamIds)
                    ->orWhere('created_by_user_id', $user->id);
            })
            ->orderByDesc('updated_at')
            ->take(30)
            ->get();

        $myOpenMatches = TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->withCount([
                'responses as pending_interest_count' => fn ($q) => $q
                    ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                    ->where('status', TeamChallengeResponse::STATUS_PENDING),
            ])
            ->where('created_by_user_id', $user->id)
            ->where('mode', TeamChallenge::MODE_OPEN)
            ->get()
            ->sort(function (TeamChallenge $a, TeamChallenge $b) {
                $aLive = $a->status === TeamChallenge::STATUS_OPEN && ! $a->isExpired();
                $bLive = $b->status === TeamChallenge::STATUS_OPEN && ! $b->isExpired();

                if ($aLive !== $bLive) {
                    return $aLive ? -1 : 1;
                }

                $aKey = ($a->match_date?->format('Y-m-d') ?? '0000-00-00') . ' ' . ($a->start_time ?? '00:00');
                $bKey = ($b->match_date?->format('Y-m-d') ?? '0000-00-00') . ' ' . ($b->start_time ?? '00:00');

                return $aLive ? ($aKey <=> $bKey) : ($bKey <=> $aKey);
            })
            ->values();

        $openMatchLocalMatches = LocalMatch::query()
            ->where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->whereIn('source_id', $myOpenMatches->where('status', TeamChallenge::STATUS_ACCEPTED)->pluck('id'))
            ->get()
            ->keyBy('source_id');

        return view('livewire.pages.local-my-challenges', [
            'myOpenMatches' => $myOpenMatches,
            'openMatchLocalMatches' => $openMatchLocalMatches,
            'inboxChallenges' => $inboxChallenges,
            'sentChallenges' => $sentChallenges,
            'acceptedChallenges' => $acceptedChallenges,
            'historyChallenges' => $historyChallenges,
            'matchLinks' => $matchLinks,
            'ledTeamIds' => $ledTeamIds,
        ]);
    }
}
