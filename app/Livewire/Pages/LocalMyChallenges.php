<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\TeamChallenge;
use App\Services\TeamChallengeService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('My Challenges | CricWire Local Cricket')]
class LocalMyChallenges extends Component
{
    public string $tab = 'inbox';
    public string $cancelReason = '';
    public ?int $cancellingChallengeId = null;

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['inbox', 'sent', 'accepted', 'history'], true)) {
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

    public function declineChallenge(int $challengeId, TeamChallengeService $service): void
    {
        $challenge = TeamChallenge::findOrFail($challengeId);
        $service->declineDirectChallenge($challenge, Auth::user());
        session()->flash('challenge_status', 'Challenge declined.');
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

        return view('livewire.pages.local-my-challenges', [
            'inboxChallenges' => $inboxChallenges,
            'sentChallenges' => $sentChallenges,
            'acceptedChallenges' => $acceptedChallenges,
            'historyChallenges' => $historyChallenges,
            'matchLinks' => $matchLinks,
            'ledTeamIds' => $ledTeamIds,
        ]);
    }
}
