<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\ContactRequest;
use App\Models\Friendship;
use App\Models\HelpQuery;
use App\Models\LocalMatch;
use App\Models\LocalMatchChangeRequest;
use App\Models\LocalMatchScorer;
use App\Models\LocalTeam;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\PlayerRating;
use App\Models\State;
use App\Models\TeamChallenge;
use App\Models\TeamChallengeResponse;
use App\Models\User;
use App\Models\UserNotification;
use App\Policies\LocalMatchPolicy;
use App\Services\LocalCricketLocationService;
use App\Services\LocalMatchService;
use App\Services\LocalPlayerStatsService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Cricket Matches, Teams, Players & Tournaments Near You | CricWire')]
class LocalCricketLanding extends Component
{
    // Match & Personal Tabs
    public string $matchTab = 'live';
    public string $matchSearch = '';
    public ?int $matchStateId = null;
    public ?int $matchCityId = null;
    public string $challengeTab = 'received';
    public bool $showPersonalDetails = false;
    public bool $showRoleSelector = false;
    /** @var array<int, string> */
    public array $selectedRoles = [];

    // Location State
    public ?string $locationState = null;
    public ?string $locationDistrict = null;
    public ?int $locationStateId = null;
    public ?int $locationDistrictId = null;
    public string $locationSource = 'all_india';
    public string $locationLabel = 'All India';

    // Location Modal Controls
    public bool $showLocationModal = false;
    public ?int $modalStateId = null;
    public ?int $modalDistrictId = null;
    public string $modalStateSearch = '';
    public string $modalDistrictSearch = '';

    // Tournament Filters
    public string $tournamentSearch = '';
    public string $tournamentBallType = '';
    public string $tournamentFormat = '';
    public string $tournamentStatus = '';
    public string $tournamentSort = 'nearest';

    // Help Query Form
    public string $helpName = '';
    public string $helpContact = '';
    public string $helpCategory = 'tournament';
    public string $helpMessage = '';
    public string $helpWebsite = ''; // honeypot
    public ?string $helpSuccess = null;
    public ?string $helpError = null;

    public ?string $actionFeedback = null;

    public function mount(LocalCricketLocationService $locationService): void
    {
        $user = Auth::user();
        $resolved = $locationService->resolve(request(), $user);

        $this->locationState = $resolved['state'];
        $this->locationDistrict = $resolved['district'];
        $this->locationStateId = $resolved['state_id'];
        $this->locationDistrictId = $resolved['district_id'];
        $this->locationSource = $resolved['source'];
        $this->locationLabel = $resolved['label'];

        $this->modalStateId = $this->locationStateId;
        $this->modalDistrictId = $this->locationDistrictId;

        if ($user) {
            $this->selectedRoles = $user->roles()->pluck('role')->all();
            $this->showRoleSelector = empty($this->selectedRoles);
            $this->helpName = (string) ($user->name ?? '');
            $this->helpContact = (string) ($user->email ?? '');
        }
    }

    public function setMatchTab(string $tab): void
    {
        if (in_array($tab, ['live', 'upcoming', 'recent'], true)) {
            $this->matchTab = $tab;
        }
    }

    public function updatedMatchStateId(): void
    {
        $this->matchCityId = null;
    }

    public function clearMatchFilters(): void
    {
        $this->matchSearch = '';
        $this->matchStateId = null;
        $this->matchCityId = null;
    }

    #[Computed]
    public function matchCities(): Collection
    {
        if (! $this->matchStateId) {
            return collect();
        }

        return City::cachedForState($this->matchStateId);
    }

    public function setChallengeTab(string $tab): void
    {
        if (in_array($tab, ['received', 'sent', 'upcoming'], true)) {
            $this->challengeTab = $tab;
        }
    }

    // --- Location Modal Actions ---
    public function openLocationModal(): void
    {
        $this->modalStateId = $this->locationStateId;
        $this->modalDistrictId = $this->locationDistrictId;
        $this->modalStateSearch = '';
        $this->modalDistrictSearch = '';
        $this->showLocationModal = true;
    }

    public function selectModalState(?int $stateId): void
    {
        $this->modalStateId = $stateId ?: null;
        $this->modalDistrictId = null;
        $this->modalDistrictSearch = '';
    }

    public function selectModalDistrict(?int $districtId): void
    {
        $this->modalDistrictId = $districtId ?: null;
    }

    public function applyLocation(LocalCricketLocationService $locationService): void
    {
        if (!$this->modalStateId && !$this->modalDistrictId) {
            $this->clearLocation($locationService);
            return;
        }

        $resolved = $locationService->saveManualLocation($this->modalStateId, $this->modalDistrictId);
        $this->locationState = $resolved['state'];
        $this->locationDistrict = $resolved['district'];
        $this->locationStateId = $resolved['state_id'];
        $this->locationDistrictId = $resolved['district_id'];
        $this->locationSource = $resolved['source'];
        $this->locationLabel = $resolved['label'];
        $this->showLocationModal = false;
    }

    public function clearLocation(LocalCricketLocationService $locationService): void
    {
        $locationService->clearManualLocation();
        $this->locationState = null;
        $this->locationDistrict = null;
        $this->locationStateId = null;
        $this->locationDistrictId = null;
        $this->locationSource = 'all_india';
        $this->locationLabel = 'All India';
        $this->modalStateId = null;
        $this->modalDistrictId = null;
        $this->showLocationModal = false;
    }

    #[Computed]
    public function allStates(): Collection
    {
        return State::cachedAll();
    }

    #[Computed]
    public function filteredStates(): Collection
    {
        $search = mb_strtolower(trim($this->modalStateSearch));
        if ($search === '') {
            return $this->allStates;
        }

        return $this->allStates->filter(
            fn ($s) => str_contains(mb_strtolower($s->name), $search)
        )->values();
    }

    #[Computed]
    public function modalDistricts(): Collection
    {
        if (!$this->modalStateId) {
            return collect();
        }

        return City::cachedForState($this->modalStateId);
    }

    #[Computed]
    public function filteredDistricts(): Collection
    {
        $search = mb_strtolower(trim($this->modalDistrictSearch));
        if ($search === '') {
            return $this->modalDistricts;
        }

        return $this->modalDistricts->filter(
            fn ($c) => str_contains(mb_strtolower($c->name), $search)
        )->values();
    }

    // --- Roles & Dashboard Migrated Actions ---
    public function toggleRole(string $role): void
    {
        $user = Auth::user();
        if (!$user || $user->isLocalBlocked()) {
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
        if (!$user) {
            return;
        }
        if ($user->isLocalBlocked()) {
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
        $this->actionFeedback = 'Your Local Cricket roles have been updated.';
    }

    public function approveChangeRequest(int $requestId): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }
        $req = LocalMatchChangeRequest::with('localMatch')->findOrFail($requestId);
        $match = $req->localMatch;

        abort_unless(app(LocalMatchPolicy::class)->reviewChangeRequest($user, $match), 403);

        if ($req->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            return;
        }

        if (in_array($match->status, [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_COMPLETED], true)) {
            $this->actionFeedback = 'Cannot approve request after match has started.';
            return;
        }

        DB::transaction(function () use ($req, $match, $user) {
            $lockedReq = LocalMatchChangeRequest::lockForUpdate()->findOrFail($req->id);
            if ($lockedReq->status !== LocalMatchChangeRequest::STATUS_PENDING) {
                return;
            }

            $lockedReq->update([
                'status' => LocalMatchChangeRequest::STATUS_APPROVED,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            if ($lockedReq->type === LocalMatchChangeRequest::TYPE_RESCHEDULE && $lockedReq->proposed_date && $lockedReq->proposed_time) {
                $startsAt = Carbon::parse(
                    $lockedReq->proposed_date->format('Y-m-d') . ' ' . $lockedReq->proposed_time,
                    'Asia/Kolkata'
                );

                $match->update([
                    'starts_at' => $startsAt,
                    'scheduled_at' => $startsAt,
                    'status' => LocalMatch::STATUS_SCHEDULED,
                ]);
            } elseif ($lockedReq->type === LocalMatchChangeRequest::TYPE_CANCEL) {
                $match->update([
                    'status' => LocalMatch::STATUS_CANCELLED,
                    'cancellation_reason' => $lockedReq->reason,
                    'cancelled_by_user_id' => $user->id,
                    'cancelled_at' => now(),
                ]);
            }
        });

        $service = app(LocalMatchService::class);
        $label = $req->type === LocalMatchChangeRequest::TYPE_CANCEL ? 'Match Cancelled' : 'Match Rescheduled';
        $service->notifyUsers(
            $service->matchStakeholders($match->fresh()),
            'local_match_request_approved',
            $label,
            "The {$req->type} request for {$match->teamA?->name} vs {$match->teamB?->name} has been approved.",
            $match->canonicalUrl(),
            ['local_match_id' => $match->id]
        );

        $this->actionFeedback = 'Match request approved.';
    }

    public function rejectChangeRequest(int $requestId): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }
        $req = LocalMatchChangeRequest::with('localMatch')->findOrFail($requestId);
        $match = $req->localMatch;

        abort_unless(app(LocalMatchPolicy::class)->reviewChangeRequest($user, $match), 403);

        if ($req->status !== LocalMatchChangeRequest::STATUS_PENDING) {
            return;
        }

        $req->update([
            'status' => LocalMatchChangeRequest::STATUS_REJECTED,
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        $this->actionFeedback = 'Match request rejected.';
    }

    // --- Friend Request Actions ---
    public function sendFriendRequest(int $targetUserId): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->redirect(route('google.redirect', ['intended' => route('local-cricket.landing', [], false)]));
            return;
        }

        if ($user->id === $targetUserId) {
            return;
        }

        $key = 'lc-friend-req:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->actionFeedback = 'Too many friend requests. Please wait a moment.';
            return;
        }
        RateLimiter::hit($key, 600);

        $target = User::find($targetUserId);
        if (!$target) {
            return;
        }

        $existing = Friendship::betweenUsers($user->id, $targetUserId)->first();
        if ($existing) {
            if ($existing->status === Friendship::STATUS_PENDING && $existing->receiver_id === $user->id) {
                $existing->update([
                    'status' => Friendship::STATUS_ACCEPTED,
                    'accepted_at' => now(),
                ]);
                $this->actionFeedback = "You are now friends with {$target->name}.";
            } elseif ($existing->status === Friendship::STATUS_DECLINED) {
                $existing->update([
                    'sender_id' => $user->id,
                    'receiver_id' => $targetUserId,
                    'status' => Friendship::STATUS_PENDING,
                    'accepted_at' => null,
                ]);
                $this->notifyFriendRequest($user, $target);
                $this->actionFeedback = "Friend request sent to {$target->name}.";
            }
            return;
        }

        Friendship::create([
            'sender_id' => $user->id,
            'receiver_id' => $targetUserId,
            'status' => Friendship::STATUS_PENDING,
        ]);

        $this->notifyFriendRequest($user, $target);
        $this->actionFeedback = "Friend request sent to {$target->name}.";
    }

    public function acceptFriendRequest(int $friendshipId): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $friendship = Friendship::where('id', $friendshipId)
            ->where('receiver_id', $user->id)
            ->where('status', Friendship::STATUS_PENDING)
            ->first();

        if ($friendship) {
            $friendship->update([
                'status' => Friendship::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);
            $this->actionFeedback = 'Friend request accepted.';
        }
    }

    public function declineFriendRequest(int $friendshipId): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $friendship = Friendship::where('id', $friendshipId)
            ->where('receiver_id', $user->id)
            ->where('status', Friendship::STATUS_PENDING)
            ->first();

        if ($friendship) {
            $friendship->update(['status' => Friendship::STATUS_DECLINED]);
            $this->actionFeedback = 'Friend request declined.';
        }
    }

    public function respondContactRequest(int $contactRequestId, string $decision): void
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $req = ContactRequest::where('id', $contactRequestId)
            ->where('receiver_id', $user->id)
            ->firstOrFail();

        if ($decision === 'accept' && $req->status === ContactRequest::STATUS_PENDING) {
            $req->update([
                'status' => ContactRequest::STATUS_ACCEPTED,
                'responded_at' => now(),
            ]);
            UserNotification::create([
                'user_id' => $req->requester_id,
                'type' => 'contact_request_accepted',
                'title' => 'Contact Request Accepted',
                'body' => "{$user->name} accepted your contact information request.",
                'action_url' => route('local-cricket.players.show', ['identifier' => $user->captain_username ?: $user->id], false),
            ]);
            $this->actionFeedback = 'Contact request accepted.';
        } elseif ($decision === 'reject' && $req->status === ContactRequest::STATUS_PENDING) {
            $req->update([
                'status' => ContactRequest::STATUS_REJECTED,
                'responded_at' => now(),
            ]);
            $this->actionFeedback = 'Contact request rejected.';
        } elseif ($decision === 'revoke' && $req->status === ContactRequest::STATUS_ACCEPTED) {
            $req->update([
                'status' => ContactRequest::STATUS_REVOKED,
                'revoked_at' => now(),
            ]);
            $this->actionFeedback = 'Contact access revoked.';
        }
    }

    // --- Help & Query Submit ---
    public function submitHelpQuery(): void
    {
        $this->helpSuccess = null;
        $this->helpError = null;

        // Honeypot spam check
        if ($this->helpWebsite !== '') {
            $this->helpSuccess = 'Your query has been submitted. Our team will get back to you soon.';
            $this->reset(['helpMessage', 'helpWebsite']);
            return;
        }

        $rateKey = 'lc-help-query:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 3)) {
            $this->helpError = 'Too many submissions. Please wait a few minutes before trying again.';
            return;
        }

        $validated = $this->validate([
            'helpName' => ['required', 'string', 'min:2', 'max:120'],
            'helpContact' => ['required', 'string', 'min:5', 'max:150'],
            'helpCategory' => ['required', 'in:' . implode(',', array_keys(HelpQuery::CATEGORIES))],
            'helpMessage' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        RateLimiter::hit($rateKey, 600);

        HelpQuery::create([
            'user_id' => Auth::id(),
            'name' => $validated['helpName'],
            'contact' => $validated['helpContact'],
            'category' => $validated['helpCategory'],
            'message' => $validated['helpMessage'],
            'status' => HelpQuery::STATUS_NEW,
            'ip_address' => request()->ip(),
        ]);

        $this->reset(['helpMessage', 'helpWebsite']);
        if (!Auth::check()) {
            $this->reset(['helpName', 'helpContact']);
        }
        $this->helpSuccess = 'Thank you! Your query has been received by our Local Cricket support team.';
    }

    private function notifyFriendRequest(User $sender, User $receiver): void
    {
        try {
            UserNotification::create([
                'user_id' => $receiver->id,
                'type' => 'friend_request',
                'title' => 'New Friend Request',
                'body' => "{$sender->name} sent you a friend request on CricWire.",
                'action_url' => route('local-cricket.landing', [], false) . '#personal-hub',
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }
    }

    public function render()
    {
        $user = Auth::user();
        $district = $this->locationDistrict;
        $state = $this->locationState;

        // 1. All-India Matches (Live -> Upcoming -> Recent) with Search, State & City filters
        $filterStateName = $this->matchStateId
            ? State::cachedAll()->firstWhere('id', (int) $this->matchStateId)?->name
            : null;
        $filterCityName = ($this->matchStateId && $this->matchCityId)
            ? City::cachedForState((int) $this->matchStateId)->firstWhere('id', (int) $this->matchCityId)?->name
            : null;

        $liveMatchesList = $this->queryAllIndiaMatches(
            [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_INTERRUPTED],
            'starts_at',
            'desc',
            $filterStateName,
            $filterCityName,
            function ($w) {
                $w->orWhere(function ($q) {
                    $q->where('status', LocalMatch::STATUS_SCHEDULED)
                        ->where('toss_status', LocalMatch::TOSS_COMPLETED)
                        ->whereNull('actual_start_at');
                });
            }
        );

        $upcomingMatchesList = $this->queryAllIndiaMatches(
            [LocalMatch::STATUS_SCHEDULED, LocalMatch::STATUS_VENUE_PENDING, 'upcoming'],
            'starts_at',
            'asc',
            $filterStateName,
            $filterCityName
        )->reject(fn ($m) => $m->isTossDoneStartPending() || $m->isHiddenFromListings())->values();

        $recentMatchesList = $this->queryAllIndiaMatches(
            [
                LocalMatch::STATUS_COMPLETED,
                LocalMatch::STATUS_CANCELLED,
                LocalMatch::STATUS_WALKOVER,
                LocalMatch::STATUS_NO_RESULT,
                LocalMatch::STATUS_ABANDONED,
                LocalMatch::STATUS_EXPIRED,
            ],
            'ended_at',
            'desc',
            $filterStateName,
            $filterCityName
        );

        $liveMatches = ['items' => $liveMatchesList, 'exact_count' => $liveMatchesList->count(), 'state_count' => $liveMatchesList->count()];
        $upcomingMatches = ['items' => $upcomingMatchesList, 'exact_count' => $upcomingMatchesList->count(), 'state_count' => $upcomingMatchesList->count()];
        $delayedMatches = ['items' => collect(), 'exact_count' => 0, 'state_count' => 0];
        $recentMatches = ['items' => $recentMatchesList, 'exact_count' => $recentMatchesList->count(), 'state_count' => $recentMatchesList->count()];

        $matchesScopeNote = null;
        if ($filterCityName && $filterStateName) {
            $matchesScopeNote = "Showing matches in {$filterCityName}, {$filterStateName}.";
        } elseif ($filterStateName) {
            $matchesScopeNote = "Showing matches in {$filterStateName}.";
        }

        // 2. Players Around You (district first, then state, then All India; public profiles only)
        $playersData = $this->queryNearbyPlayers($district, $state, $user?->id);
        $playerIds = $playersData['players']->pluck('id')->map(fn ($id) => (int) $id)->all();
        $playerRecords = ! empty($playerIds) ? LocalPlayerStatsService::computeMatchRecords($playerIds) : [];
        $friendStates = [];
        if ($user && ! empty($playerIds)) {
            $friendships = Friendship::where(function ($q) use ($user, $playerIds) {
                $q->where('sender_id', $user->id)->whereIn('receiver_id', $playerIds);
            })->orWhere(function ($q) use ($user, $playerIds) {
                $q->where('receiver_id', $user->id)->whereIn('sender_id', $playerIds);
            })->get();

            foreach ($friendships as $f) {
                $otherId = $f->sender_id === $user->id ? $f->receiver_id : $f->sender_id;
                if ($f->status === Friendship::STATUS_ACCEPTED) {
                    $friendStates[$otherId] = ['status' => 'friends', 'id' => $f->id];
                } elseif ($f->status === Friendship::STATUS_PENDING) {
                    $friendStates[$otherId] = [
                        'status' => $f->sender_id === $user->id ? 'sent' : 'accept',
                        'id' => $f->id,
                    ];
                }
            }
        }

        // 3. Tournaments Near You (with filters + sorting + fallback)
        $tournamentsData = $this->queryNearbyTournaments($district, $state);

        // 4. Personal Hub Data (Logged in ONLY)
        $personal = null;
        if ($user) {
            $user->load('roles');
            $isCreator = $user->hasRole(LocalUserRole::ROLE_CREATOR);
            $isOrganizer = $user->hasRole(LocalUserRole::ROLE_ORGANIZER);
            $isScorer = $user->hasRole(LocalUserRole::ROLE_SCORER);

            $myTeams = LocalTeam::query()
                ->with(['captain'])
                ->withCount('members')
                ->where(function ($q) use ($user) {
                    $q->where('created_by', $user->id)
                        ->orWhere('created_by_user_id', $user->id)
                        ->orWhere('captain_user_id', $user->id)
                        ->orWhere('vice_captain_user_id', $user->id)
                        ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                })
                ->latest()
                ->get();

            $userTeamIds = $myTeams->pluck('id')->all();

            $myUpcomingMatchesCount = LocalMatch::query()
                ->whereIn('status', [LocalMatch::STATUS_SCHEDULED, LocalMatch::STATUS_VENUE_PENDING, 'upcoming'])
                ->where(function ($q) use ($user, $userTeamIds) {
                    $q->where('creator_id', $user->id)
                        ->orWhere('organizer_id', $user->id);
                    if (!empty($userTeamIds)) {
                        $q->orWhereIn('team_a_id', $userTeamIds)->orWhereIn('team_b_id', $userTeamIds);
                    }
                })
                ->count();

            $assignedScorerMatchIds = LocalMatchScorer::where('user_id', $user->id)
                ->pluck('local_match_id')
                ->all();

            $myScoringMatches = LocalMatch::with(['teamA', 'teamB'])
                ->where(function ($q) use ($user, $assignedScorerMatchIds) {
                    $q->where('scorer_id', $user->id);
                    if (!empty($assignedScorerMatchIds)) {
                        $q->orWhereIn('id', $assignedScorerMatchIds);
                    }
                })
                ->whereIn('status', [LocalMatch::STATUS_LIVE, LocalMatch::STATUS_INNINGS_BREAK, LocalMatch::STATUS_SCHEDULED])
                ->latest()
                ->get();

            $myTournaments = $isOrganizer
                ? LocalTournament::withCount('teams')->where('organizer_id', $user->id)->latest()->get()
                : collect();

            $incomingFriendRequests = Friendship::with('sender')
                ->where('receiver_id', $user->id)
                ->where('status', Friendship::STATUS_PENDING)
                ->latest()
                ->get();

            $incomingContactRequests = ContactRequest::with('requester')
                ->where('receiver_id', $user->id)
                ->where('status', ContactRequest::STATUS_PENDING)
                ->latest()
                ->get();

            $receivedChallenges = empty($userTeamIds) ? collect() : TeamChallenge::with(['challengerTeam', 'opponentTeam'])
                ->whereIn('opponent_team_id', $userTeamIds)
                ->whereIn('status', [TeamChallenge::STATUS_PENDING, TeamChallenge::STATUS_COUNTERED])
                ->latest()
                ->take(10)
                ->get();

            $sentChallenges = empty($userTeamIds) ? collect() : TeamChallenge::with(['challengerTeam', 'opponentTeam'])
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

            $upcomingChallenges = empty($userTeamIds) ? collect() : TeamChallenge::with(['challengerTeam', 'opponentTeam'])
                ->where('status', TeamChallenge::STATUS_ACCEPTED)
                ->where(function ($q) use ($userTeamIds) {
                    $q->whereIn('challenger_team_id', $userTeamIds)
                        ->orWhereIn('opponent_team_id', $userTeamIds);
                })
                ->orderBy('match_date')
                ->take(10)
                ->get();

            $venuePendingCreatorMatches = LocalMatch::with(['teamA', 'teamB', 'tournament'])
                ->where('status', LocalMatch::STATUS_VENUE_PENDING)
                ->where(function ($q) use ($user) {
                    $q->where('creator_id', $user->id)->orWhere('organizer_id', $user->id);
                })
                ->latest()
                ->get();

            $venuePendingOpponentMatches = LocalMatch::with(['teamA', 'teamB', 'tournament'])
                ->where('status', LocalMatch::STATUS_VENUE_PENDING)
                ->where(function ($q) use ($user) {
                    $q->where('team_b_captain_id', $user->id)
                        ->orWhere(function ($tq) use ($user) {
                            $tq->where('source_type', LocalMatch::SOURCE_TOURNAMENT)
                                ->where('team_a_captain_id', $user->id);
                        });
                })
                ->where(fn ($q) => $q->whereNull('creator_id')->orWhere('creator_id', '!=', $user->id))
                ->where(fn ($q) => $q->whereNull('organizer_id')->orWhere('organizer_id', '!=', $user->id))
                ->latest()
                ->get();

            $pendingChangeRequests = LocalMatchChangeRequest::with(['localMatch.teamA', 'localMatch.teamB', 'requester'])
                ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
                ->whereHas('localMatch', fn ($q) => $q->where('creator_id', $user->id)->orWhere('organizer_id', $user->id))
                ->latest()
                ->get();

            $pendingRequestsCount = $incomingFriendRequests->count()
                + $incomingContactRequests->count()
                + $receivedChallenges->count()
                + $pendingChangeRequests->count()
                + $venuePendingCreatorMatches->count()
                + $venuePendingOpponentMatches->count();

            $personal = [
                'isCreator' => $isCreator,
                'isOrganizer' => $isOrganizer,
                'isScorer' => $isScorer,
                'myTeams' => $myTeams,
                'myUpcomingMatchesCount' => $myUpcomingMatchesCount,
                'myScoringMatches' => $myScoringMatches,
                'myTournaments' => $myTournaments,
                'incomingFriendRequests' => $incomingFriendRequests,
                'incomingContactRequests' => $incomingContactRequests,
                'receivedChallenges' => $receivedChallenges,
                'sentChallenges' => $sentChallenges,
                'upcomingChallenges' => $upcomingChallenges,
                'venuePendingCreatorMatches' => $venuePendingCreatorMatches,
                'venuePendingOpponentMatches' => $venuePendingOpponentMatches,
                'pendingChangeRequests' => $pendingChangeRequests,
                'pendingRequestsCount' => $pendingRequestsCount,
            ];
        }

        $testimonials = collect(config('local_cricket.testimonials', []))->take(3);

        $seoData = [
            'title' => 'Local Cricket Matches, Teams, Players & Tournaments Near You | CricWire',
            'description' => 'Find local cricket matches, players and tournaments near you. Create your player profile and team, challenge local teams, organise tournaments and follow live local scores on CricWire.',
            'canonical' => url('/local-cricket'),
        ];

        return view('livewire.pages.local-cricket-landing', [
            'seoData' => $seoData,
            'liveMatches' => $liveMatches['items'],
            'upcomingMatches' => $upcomingMatches['items'],
            'delayedMatches' => $delayedMatches['items'],
            'recentMatches' => $recentMatches['items'],
            'matchesScopeNote' => $matchesScopeNote,
            'players' => $playersData['players'],
            'playerRecords' => $playerRecords,
            'playersScopeNote' => $playersData['note'],
            'friendStates' => $friendStates,
            'tournaments' => $tournamentsData['tournaments'],
            'tournamentsScopeNote' => $tournamentsData['note'],
            'personal' => $personal,
            'testimonials' => $testimonials,
        ])->layoutData(['seoData' => $seoData]);
    }

    private function queryAllIndiaMatches(
        array $statuses,
        string $orderCol,
        string $dir,
        ?string $filterStateName,
        ?string $filterCityName,
        ?callable $extraWhere = null
    ): Collection {
        $search = trim($this->matchSearch);

        $query = LocalMatch::with(['teamA', 'teamB', 'tournament', 'innings'])
            ->where(function ($w) use ($statuses, $extraWhere) {
                $w->whereIn('status', $statuses);
                if ($extraWhere) {
                    $extraWhere($w);
                }
            });

        if ($filterStateName) {
            $query->where('state', $filterStateName);
        }

        if ($filterCityName) {
            $query->where(function ($w) use ($filterCityName) {
                $w->where('city', $filterCityName)->orWhere('ground_city', $filterCityName);
            });
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($w) use ($like) {
                $w->where('ground_name', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('ground_city', 'like', $like)
                    ->orWhere('state', 'like', $like)
                    ->orWhereHas('teamA', fn ($tq) => $tq->where('name', 'like', $like))
                    ->orWhereHas('teamB', fn ($tq) => $tq->where('name', 'like', $like))
                    ->orWhereHas('tournament', fn ($tq) => $tq->where('name', 'like', $like));
            });
        }

        return $query->orderBy($orderCol, $dir)->orderByDesc('id')->take(60)->get();
    }

    private function queryMatchesByStatus(array $statuses, ?string $district, ?string $state, string $dir = 'desc', ?callable $extraWhere = null): array
    {
        $base = LocalMatch::with(['teamA', 'teamB', 'tournament', 'innings'])
            ->where(function ($w) use ($statuses, $extraWhere) {
                $w->whereIn('status', $statuses);
                if ($extraWhere) {
                    $extraWhere($w);
                }
            });

        $orderCol = in_array(LocalMatch::STATUS_COMPLETED, $statuses, true) ? 'ended_at' : 'starts_at';
        $exactCount = 0;
        $stateCount = 0;

        if ($district) {
            $q = (clone $base)->where(function ($w) use ($district) {
                $w->where('city', $district)->orWhere('ground_city', $district);
            });
            $exactCount = $q->count();
            if ($exactCount > 0) {
                return [
                    'items' => $q->orderBy($orderCol, $dir)->take(12)->get(),
                    'exact_count' => $exactCount,
                    'state_count' => $exactCount,
                ];
            }
        }

        if ($state) {
            $q = (clone $base)->where('state', $state);
            $stateCount = $q->count();
            if ($stateCount > 0) {
                return [
                    'items' => $q->orderBy($orderCol, $dir)->take(12)->get(),
                    'exact_count' => $exactCount,
                    'state_count' => $stateCount,
                ];
            }
        }

        return [
            'items' => (clone $base)->orderBy($orderCol, $dir)->take(12)->get(),
            'exact_count' => $exactCount,
            'state_count' => $stateCount,
        ];
    }

    private function queryNearbyPlayers(?string $district, ?string $state, ?int $excludeUserId): array
    {
        $base = User::query()
            ->withAvg('playerRatingsReceived', 'rating')
            ->withCount('playerRatingsReceived')
            ->whereNotNull('playing_role')
            ->where('playing_role', '!=', '')
            ->where('is_local_blocked', false)
            ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId));

        $note = null;
        if ($district) {
            // Respect hide_district: never expose or filter-reveal users who hid their district when searching by district
            $districtPlayers = (clone $base)
                ->where('hide_district', false)
                ->where('city', $district)
                ->orderByDesc('player_ratings_received_avg_rating')
                ->latest()
                ->take(12)
                ->get();

            if ($districtPlayers->isNotEmpty()) {
                return ['players' => $districtPlayers, 'note' => null];
            }
        }

        if ($state) {
            $statePlayers = (clone $base)
                ->where('state', $state)
                ->orderByDesc('player_ratings_received_avg_rating')
                ->latest()
                ->take(12)
                ->get();

            if ($statePlayers->isNotEmpty()) {
                $note = $district ? "No public players listed in {$district} yet. Showing players in {$state}." : null;
                return ['players' => $statePlayers, 'note' => $note];
            }
        }

        $allPlayers = (clone $base)
            ->orderByDesc('player_ratings_received_avg_rating')
            ->latest()
            ->take(12)
            ->get();

        if ($district || $state) {
            $note = "Showing players across India.";
        }

        return ['players' => $allPlayers, 'note' => $note];
    }

    private function queryNearbyTournaments(?string $district, ?string $state): array
    {
        $applyFilters = function ($q) {
            if (trim($this->tournamentSearch) !== '') {
                $term = '%' . trim($this->tournamentSearch) . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('name', 'like', $term)
                        ->orWhere('ground_name', 'like', $term)
                        ->orWhere('city', 'like', $term);
                });
            }
            if ($this->tournamentBallType !== '') {
                $q->where('ball_type', $this->tournamentBallType);
            }
            if ($this->tournamentFormat !== '') {
                $q->where('match_type', $this->tournamentFormat);
            }
            if ($this->tournamentStatus !== '') {
                if ($this->tournamentStatus === 'live') {
                    $q->whereIn('status', ['live', 'ongoing']);
                } else {
                    $q->where('status', $this->tournamentStatus);
                }
            }
        };

        $applySort = function ($q) {
            match ($this->tournamentSort) {
                'starting_soon' => $q->orderBy('start_date', 'asc'),
                'recently_added' => $q->orderByDesc('created_at'),
                'prize_high' => $q->orderByDesc('prizes')->orderBy('start_date', 'asc'),
                default => $q->orderByRaw("CASE WHEN status IN ('live','ongoing') THEN 0 WHEN status = 'upcoming' THEN 1 ELSE 2 END")
                    ->orderBy('start_date', 'asc'),
            };
        };

        $base = LocalTournament::with(['organizer'])->withCount('teams');
        $applyFilters($base);

        $note = null;
        if ($district) {
            $districtQuery = (clone $base)->where(function ($w) use ($district) {
                $w->where('city', $district)->orWhere('ground_city', $district);
            });
            $applySort($districtQuery);
            $items = $districtQuery->take(9)->get();
            if ($items->isNotEmpty()) {
                return ['tournaments' => $items, 'note' => null];
            }
        }

        if ($state) {
            $stateQuery = (clone $base)->where('state', $state);
            $applySort($stateQuery);
            $items = $stateQuery->take(9)->get();
            if ($items->isNotEmpty()) {
                $note = $district ? "No tournaments found in {$district}. Showing tournaments in {$state}." : null;
                return ['tournaments' => $items, 'note' => $note];
            }
        }

        $applySort($base);
        $items = $base->take(9)->get();
        if (($district || $state) && $items->isNotEmpty()) {
            $note = "No tournaments found in {$this->locationLabel}. Showing tournaments across India.";
        }

        return ['tournaments' => $items, 'note' => $note];
    }
}
