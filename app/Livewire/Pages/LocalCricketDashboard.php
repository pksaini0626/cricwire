<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Policies\LocalMatchPolicy;
use App\Services\LocalMatchService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Cricket Dashboard | Cricwire')]
class LocalCricketDashboard extends Component
{
    public string $matchFeedTab = 'live';
    public bool $showAreaMatches = false;
    /** @var array<int, string> */
    public array $selectedRoles = [];

    public bool $showRoleSelector = false;
    public string $challengeTab = 'received';

    public function setChallengeTab(string $tab): void
    {
        if (in_array($tab, ['received', 'sent', 'upcoming'], true)) {
            $this->challengeTab = $tab;
        }
    }

    public function mount(): void
    {
        $user = Auth::user();
        $this->selectedRoles = $user->roles()->pluck('role')->all();
        $this->showRoleSelector = empty($this->selectedRoles);
    }

    public function toggleRole(string $role): void
    {
        if (auth()->user()?->isLocalBlocked()) {
            session()->flash('error', auth()->user()->localBlockedMessage());
            return;
        }
        if (!in_array($role, LocalUserRole::ALLOWED_ROLES, true)) {
            return;
        }

        if (in_array($role, $this->selectedRoles, true)) {
            $this->selectedRoles = array_values(array_diff($this->selectedRoles, [$role]));
        } else {
            $this->selectedRoles[] = $role;
        }
    }

    public function saveRoles(): void
    {
        $user = Auth::user();
        if ($user?->isLocalBlocked()) {
            session()->flash('error', $user->localBlockedMessage());
            return;
        }
        $validRoles = array_values(array_intersect($this->selectedRoles, LocalUserRole::ALLOWED_ROLES));

        $user->roles()->whereNotIn('role', $validRoles)->delete();

        foreach ($validRoles as $role) {
            LocalUserRole::firstOrCreate([
                'user_id' => $user->id,
                'role' => $role,
            ]);
        }

        $this->selectedRoles = $validRoles;
        $this->showRoleSelector = empty($validRoles);

        session()->flash('local_role_saved', 'Your Local Cricket roles have been updated.');
    }

    public function render()
    {
        $user = Auth::user();
        $user->load('roles');

        $isCreator = $user->hasRole(LocalUserRole::ROLE_CREATOR);
        $isOrganizer = $user->hasRole(LocalUserRole::ROLE_ORGANIZER);
        $isScorer = $user->hasRole(LocalUserRole::ROLE_SCORER);

        $myTeams = $isCreator
            ? LocalTeam::where('created_by', $user->id)->latest()->get()
            : collect();

        $myTournaments = $isOrganizer
            ? LocalTournament::where('organizer_id', $user->id)->latest()->get()
            : collect();

        $myMatches = $isOrganizer
            ? LocalMatch::where('organizer_id', $user->id)->latest()->get()
            : collect();

        $myScoringMatches = $isScorer
            ? LocalMatch::whereHas('scorers', fn ($q) => $q->where('user_id', $user->id))
                ->with(['scorers' => fn ($q) => $q->where('user_id', $user->id)])
                ->latest()
                ->get()
            : collect();

        $userTeamIds = LocalTeam::query()
            ->where(function ($q) use ($user) {
                $q->where('created_by_user_id', $user->id)
                    ->orWhere('created_by', $user->id)
                    ->orWhere('captain_user_id', $user->id)
                    ->orWhere('vice_captain_user_id', $user->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
            })
            ->pluck('id')
            ->all();

        $receivedChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->whereIn('opponent_team_id', $userTeamIds)
            ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED])
            ->latest()
            ->take(10)
            ->get();

        $sentChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->where(function ($q) use ($userTeamIds, $user) {
                $q->whereIn('challenger_team_id', $userTeamIds)
                    ->orWhere('created_by_user_id', $user->id);
            })
            ->whereIn('status', [
                TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL,
                TeamChallenge::STATUS_PENDING,
                TeamChallenge::STATUS_COUNTERED,
                TeamChallenge::STATUS_OPEN,
            ])
            ->latest()
            ->take(10)
            ->get();

        $upcomingChallenges = empty($userTeamIds) ? collect() : TeamChallenge::query()
            ->with(['challengerTeam', 'opponentTeam'])
            ->where('status', TeamChallenge::STATUS_ACCEPTED)
            ->where(function ($q) use ($userTeamIds) {
                $q->whereIn('challenger_team_id', $userTeamIds)
                    ->orWhereIn('opponent_team_id', $userTeamIds);
            })
            ->orderBy('match_date')
            ->take(10)
            ->get();

        $openChallengesNearYou = TeamChallenge::query()
            ->with(['challengerTeam'])
            ->where('mode', TeamChallenge::MODE_OPEN)
            ->where('status', TeamChallenge::STATUS_OPEN)
            ->when(!empty($user->city), fn ($q) => $q->where('target_district', $user->city))
            ->when(!empty($userTeamIds), fn ($q) => $q->whereNotIn('challenger_team_id', $userTeamIds))
            ->latest()
            ->take(4)
            ->get();

        $actionBadgeCount = empty($userTeamIds) ? 0 : (
            TeamChallenge::query()
                ->whereIn('challenger_team_id', $userTeamIds)
                ->where('status', TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL)
                ->count()
            + $receivedChallenges->count()
            + TeamChallengeResponse::query()
                ->whereHas('challenge', fn ($q) => $q->whereIn('challenger_team_id', $userTeamIds)->where('status', TeamChallenge::STATUS_OPEN))
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->where('status', TeamChallengeResponse::STATUS_PENDING)
                ->count()
        );

        $venuePendingCreatorMatches = LocalMatch::query()
            ->with(['teamA', 'teamB', 'tournament'])
            ->where('status', LocalMatch::STATUS_VENUE_PENDING)
            ->where(function ($q) use ($user) {
                $q->where('creator_id', $user->id)
                    ->orWhere('organizer_id', $user->id);
            })
            ->latest()
            ->get();

        $venuePendingOpponentMatches = LocalMatch::query()
            ->with(['teamA', 'teamB', 'tournament'])
            ->where('status', LocalMatch::STATUS_VENUE_PENDING)
            ->where(function ($q) use ($user) {
                $q->where('team_b_captain_id', $user->id)
                    ->orWhere(function ($tq) use ($user) {
                        $tq->where('source_type', LocalMatch::SOURCE_TOURNAMENT)
                            ->where('team_a_captain_id', $user->id);
                    });
            })
            ->where(function ($q) use ($user) {
                $q->whereNull('creator_id')->orWhere('creator_id', '!=', $user->id);
            })
            ->where(function ($q) use ($user) {
                $q->whereNull('organizer_id')->orWhere('organizer_id', '!=', $user->id);
            })
            ->latest()
            ->get();

        $pendingChangeRequests = LocalMatchChangeRequest::query()
            ->with(['localMatch.teamA', 'localMatch.teamB', 'requester'])
            ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
            ->whereHas('localMatch', function ($q) use ($user) {
                $q->where('creator_id', $user->id)
                    ->orWhere('organizer_id', $user->id);
            })
            ->latest()
            ->get();

        $myTeamIds = $myTeams->pluck('id')->all();
        $assignedScorerMatchIds = \App\Models\LocalMatchScorer::where('user_id', $user->id)
            ->pluck('local_match_id')
            ->all();

        $baseFeedQuery = function () use ($user, $myTeamIds, $assignedScorerMatchIds) {
            $q = LocalMatch::with(['teamA', 'teamB', 'tournament', 'innings']);
            if ($this->showAreaMatches && ($user->city || $user->state)) {
                $q->where(function ($w) use ($user) {
                    if ($user->city) {
                        $w->where('city', $user->city)->orWhere('ground_city', $user->city);
                    }
                    if ($user->state) {
                        $w->orWhere('state', $user->state);
                    }
                });
            } else {
                $q->where(function ($w) use ($user, $myTeamIds, $assignedScorerMatchIds) {
                    $w->where('creator_id', $user->id)
                        ->orWhere('organizer_id', $user->id)
                        ->orWhere('scorer_id', $user->id);
                    if (!empty($assignedScorerMatchIds)) {
                        $w->orWhereIn('id', $assignedScorerMatchIds);
                    }
                    if (!empty($myTeamIds)) {
                        $w->orWhereIn('team_a_id', $myTeamIds)
                            ->orWhereIn('team_b_id', $myTeamIds);
                    }
                });
            }
            return $q;
        };

        $dashboardLiveMatches = $baseFeedQuery()
            ->whereIn('status', [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK])
            ->orderByDesc('starts_at')
            ->take(10)
            ->get();

        $dashboardUpcomingMatches = $baseFeedQuery()
            ->whereIn('status', [LocalMatch::STATUS_SCHEDULED, LocalMatch::STATUS_VENUE_PENDING, 'upcoming'])
            ->orderBy('starts_at')
            ->take(10)
            ->get();

        $dashboardRecentMatches = $baseFeedQuery()
            ->whereIn('status', [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_CANCELLED])
            ->orderByDesc('ended_at')
            ->orderByDesc('updated_at')
            ->take(10)
            ->get();

        $timingService = app(\App\Services\MatchTimingService::class);
        $actionRequiredMatches = $baseFeedQuery()
            ->where(function ($w) {
                $w->where(function ($q) {
                    $q->where('status', LocalMatch::STATUS_SCHEDULED)
                        ->whereNull('actual_start_at')
                        ->where('scheduled_at', '<=', now()->subMinutes(30));
                })->orWhere('status', LocalMatch::STATUS_INTERRUPTED);
            })
            ->orderBy('scheduled_at')
            ->take(20)
            ->get()
            ->filter(function ($m) use ($timingService, $user) {
                if ($m->status === LocalMatch::STATUS_INTERRUPTED) {
                    return $timingService->canInterruptOrResume($user, $m);
                }

                if ($m->last_status_updated_at && $m->last_status_updated_at->gt(now()->subMinutes(30))) {
                    return false;
                }

                return $timingService->canDelayUpdate($user, $m) || $timingService->canStartLate($user, $m);
            })
            ->take(5)
            ->values();

        return view('livewire.pages.local-cricket-dashboard', [
            'user' => $user,
            'actionRequiredMatches' => $actionRequiredMatches,
            'isCreator' => $isCreator,
            'isOrganizer' => $isOrganizer,
            'isScorer' => $isScorer,
            'myTeams' => $myTeams,
            'myTournaments' => $myTournaments,
            'myMatches' => $myMatches,
            'myScoringMatches' => $myScoringMatches,
            'receivedChallenges' => $receivedChallenges,
            'sentChallenges' => $sentChallenges,
            'upcomingChallenges' => $upcomingChallenges,
            'openChallengesNearYou' => $openChallengesNearYou,
            'actionBadgeCount' => $actionBadgeCount,
            'venuePendingCreatorMatches' => $venuePendingCreatorMatches,
            'venuePendingOpponentMatches' => $venuePendingOpponentMatches,
            'pendingChangeRequests' => $pendingChangeRequests,
            'dashboardLiveMatches' => $dashboardLiveMatches,
            'dashboardUpcomingMatches' => $dashboardUpcomingMatches,
            'dashboardRecentMatches' => $dashboardRecentMatches,
            'assignedScorerMatchIds' => $assignedScorerMatchIds,
        ]);
    }

    public function approveChangeRequest(int $requestId): void
    {
        $user = Auth::user();
        $req = LocalMatchChangeRequest::with('localMatch')->findOrFail($requestId);
        $match = $req->localMatch;

        abort_unless(app(LocalMatchPolicy::class)->reviewChangeRequest($user, $match), 403);

        if ($req->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            return;
        }

        try {
            if ($req->type === LocalMatchChangeRequest::TYPE_CANCEL) {
                app(\App\Services\MatchTimingService::class)->cancelMatch($match, $user, $req->reason ?: 'Cancelled by organiser');
                $req->update([
                    'status' => LocalMatchChangeRequest::STATUS_APPROVED,
                    'reviewed_by' => $user->id,
                    'reviewed_at' => now(),
                ]);
            } else {
                app(\App\Services\MatchTimingService::class)->acceptChangeProposal($req, $user);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first() ?: 'Could not approve this request.');
            return;
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            session()->flash('error', 'You are not allowed to approve this request.');
            return;
        }

        session()->flash('local_role_saved', 'Request approved.');
    }

    public function rejectChangeRequest(int $requestId): void
    {
        $user = Auth::user();
        $req = LocalMatchChangeRequest::with('localMatch')->findOrFail($requestId);
        $match = $req->localMatch;

        abort_unless(app(LocalMatchPolicy::class)->reviewChangeRequest($user, $match), 403);

        if ($req->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            return;
        }

        try {
            app(\App\Services\MatchTimingService::class)->rejectChangeProposal($req, $user);
        } catch (\Illuminate\Validation\ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first() ?: 'Could not reject this request.');
            return;
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            session()->flash('error', 'You are not allowed to reject this request.');
            return;
        }

        session()->flash('local_role_saved', 'Request rejected.');
    }
}
