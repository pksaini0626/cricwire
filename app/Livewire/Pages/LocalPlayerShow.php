<?php

namespace App\Livewire\Pages;

use App\Models\Friendship;
use App\Models\LocalBall;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournamentAward;
use App\Models\PlayerRating;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalPlayerShow extends Component
{
    public int $playerId = 0;
    public ?int $memberId = null;
    public bool $isUnverified = false;
    public string $identifier = '';
    public string $activeTab = 'matches';

    public function setTab(string $tab): void
    {
        $allowed = ['matches', 'stats', 'awards', 'badges', 'teams', 'photos', 'connections', 'profile'];
        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    // Rating form
    public int $ratingScore = 5;
    public string $ratingReview = '';
    public ?string $ratingFeedback = null;

    public ?string $friendFeedback = null;

    public function mount(?string $identifier = null, ?string $district = null, ?string $playername = null, ?string $id = null): void
    {
        if ($id !== null) {
            // Unverified player profile: /local-cricket/{district}/{playername}/m{member_id}
            if (str_starts_with($id, 'm') && ctype_digit(substr($id, 1))) {
                $member = LocalTeamMember::with(['team', 'user'])->findOrFail((int) substr($id, 1));
                if ($member->user) {
                    $this->redirect($member->user->playerProfileUrl(), navigate: false);
                    return;
                }

                $expectedDistrict = $member->playerDistrictSlug();
                $expectedName = $member->playerNameSlug();
                if ($district !== $expectedDistrict || $playername !== $expectedName) {
                    $this->redirect($member->playerProfileUrl(), navigate: false);
                    return;
                }

                $this->isUnverified = true;
                $this->memberId = $member->id;
                $this->identifier = 'm' . $member->id;
                return;
            }

            // Verified player profile: /local-cricket/{district}/{playername}/{user_id}
            if (! ctype_digit($id)) {
                abort(404);
            }
            $player = User::findOrFail((int) $id);
            $expectedDistrict = $player->playerDistrictSlug();
            $expectedName = $player->playerNameSlug();

            if ($district !== $expectedDistrict || $playername !== $expectedName) {
                $this->redirect($player->playerProfileUrl(), navigate: false);
                return;
            }
        } else {
            $identifier = (string) $identifier;
            $player = User::query()
                ->when(
                    ctype_digit($identifier),
                    fn ($q) => $q->where('id', (int) $identifier),
                    fn ($q) => $q->where('captain_username', $identifier)
                )
                ->first();

            // Fallback: unverified players (local_team_members.id) should open too instead of 404
            if (! $player && ctype_digit($identifier)) {
                $member = LocalTeamMember::with(['team', 'user'])->find((int) $identifier);
                if ($member) {
                    $this->redirect($member->playerProfileUrl(), navigate: false);
                    return;
                }
            }

            if (! $player) {
                abort(404);
            }

            // Redirect legacy /local-cricket/player/{identifier} to canonical SEO URL
            $this->redirect($player->playerProfileUrl(), navigate: false);
            return;
        }

        $this->playerId = $player->id;
        $this->identifier = (string) $player->id;

        if ($viewer = Auth::user()) {
            $existingRating = PlayerRating::where('rater_id', $viewer->id)
                ->where('rated_user_id', $this->playerId)
                ->first();
            if ($existingRating) {
                $this->ratingScore = (int) $existingRating->rating;
                $this->ratingReview = (string) ($existingRating->review ?? '');
            }
        }
    }

    public function submitRating(): void
    {
        $viewer = Auth::user();
        if (! $viewer) {
            $player = User::find($this->playerId);
            $intended = $player ? parse_url($player->playerProfileUrl(), PHP_URL_PATH) : route('local-cricket.players.index', [], false);
            $this->redirect(route('google.redirect', ['intended' => $intended]));
            return;
        }

        if ($viewer->id === $this->playerId) {
            $this->ratingFeedback = 'You cannot rate your own profile.';
            return;
        }

        $rateKey = 'lc-rate-player:' . $viewer->id;
        if (RateLimiter::tooManyAttempts($rateKey, 15)) {
            $this->ratingFeedback = 'Too many rating submissions. Please try again shortly.';
            return;
        }
        RateLimiter::hit($rateKey, 600);

        $validated = $this->validate([
            'ratingScore' => ['required', 'integer', 'min:1', 'max:5'],
            'ratingReview' => ['nullable', 'string', 'max:500'],
        ]);

        PlayerRating::updateOrCreate(
            [
                'rater_id' => $viewer->id,
                'rated_user_id' => $this->playerId,
            ],
            [
                'rating' => $validated['ratingScore'],
                'review' => trim((string) ($validated['ratingReview'] ?? '')) ?: null,
            ]
        );

        $this->ratingFeedback = 'Your rating has been saved.';
    }

    public function sendFriendRequest(): void
    {
        $this->friendFeedback = null;
        $viewer = Auth::user();
        if (! $viewer) {
            $player = User::find($this->playerId);
            $intended = $player ? parse_url($player->playerProfileUrl(), PHP_URL_PATH) : route('local-cricket.players.index', [], false);
            $this->redirect(route('google.redirect', ['intended' => $intended]));
            return;
        }
        if ($viewer->id === $this->playerId) {
            return;
        }

        $rateKey = 'lc-friend-req:' . $viewer->id;
        if (RateLimiter::tooManyAttempts($rateKey, 20)) {
            $this->friendFeedback = 'Too many friend requests. Please wait a moment.';
            return;
        }
        RateLimiter::hit($rateKey, 600);

        $existing = Friendship::betweenUsers($viewer->id, $this->playerId)->first();
        if ($existing) {
            if ($existing->status === Friendship::STATUS_PENDING && (int) $existing->receiver_id === (int) $viewer->id) {
                $existing->update(['status' => Friendship::STATUS_ACCEPTED, 'accepted_at' => now()]);
                $this->friendFeedback = 'You are now friends! Previous matches are now unlocked.';
                try {
                    UserNotification::create([
                        'user_id' => $this->playerId,
                        'type' => 'friend_request_accepted',
                        'title' => 'Friend Request Accepted',
                        'body' => "{$viewer->name} accepted your friend request on CricWire.",
                        'action_url' => $viewer->playerProfileUrl(),
                    ]);
                } catch (\Throwable $e) {
                }
            } elseif ($existing->status === Friendship::STATUS_DECLINED) {
                $existing->update([
                    'sender_id' => $viewer->id,
                    'receiver_id' => $this->playerId,
                    'status' => Friendship::STATUS_PENDING,
                    'accepted_at' => null,
                ]);
                $this->friendFeedback = 'Friend request sent!';
            }
            return;
        }

        Friendship::create([
            'sender_id' => $viewer->id,
            'receiver_id' => $this->playerId,
            'status' => Friendship::STATUS_PENDING,
        ]);

        try {
            UserNotification::create([
                'user_id' => $this->playerId,
                'type' => 'friend_request',
                'title' => 'New Friend Request',
                'body' => "{$viewer->name} sent you a friend request on CricWire.",
                'action_url' => route('local-cricket.landing', [], false) . '#personal-hub',
            ]);
        } catch (\Throwable $e) {
        }

        $this->friendFeedback = 'Friend request sent!';
    }

    public function removeFriend(): void
    {
        $this->friendFeedback = null;
        $viewer = Auth::user();
        if (! $viewer || $viewer->id === $this->playerId) {
            return;
        }

        $existing = Friendship::betweenUsers($viewer->id, $this->playerId)->first();
        if (! $existing) {
            return;
        }

        $wasFriends = $existing->status === Friendship::STATUS_ACCEPTED;
        $existing->delete();

        $this->friendFeedback = $wasFriends
            ? 'Removed from your friends list.'
            : 'Friend request removed.';
    }

    public function cancelFriendRequest(): void
    {
        $this->removeFriend();
    }

    private function safeExternalUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : null;
    }

    public function render()
    {
        if ($this->isUnverified && $this->memberId) {
            $member = LocalTeamMember::with('team')->findOrFail($this->memberId);

            $batRow = LocalBall::query()
                ->where('striker_member_id', $member->id)
                ->selectRaw('COALESCE(SUM(CASE WHEN extra_type IS NULL OR extra_type = "noball" THEN runs ELSE 0 END), 0) as runs')
                ->selectRaw('COALESCE(SUM(CASE WHEN runs = 4 AND (extra_type IS NULL OR extra_type = "noball") THEN 1 ELSE 0 END), 0) as fours')
                ->selectRaw('COALESCE(SUM(CASE WHEN runs = 6 AND (extra_type IS NULL OR extra_type = "noball") THEN 1 ELSE 0 END), 0) as sixes')
                ->first();

            $wickets = LocalBall::query()
                ->where('bowler_member_id', $member->id)
                ->where('is_wicket', true)
                ->where(function ($q) {
                    $q->whereNull('wicket_type')
                        ->orWhereNotIn('wicket_type', ['Run Out', 'run_out', 'Retired Hurt', 'retired_hurt']);
                })
                ->count();

            $matchIds = LocalBall::query()
                ->where('striker_member_id', $member->id)
                ->orWhere('non_striker_member_id', $member->id)
                ->orWhere('bowler_member_id', $member->id)
                ->distinct()
                ->pluck('local_match_id');

            $unverifiedMatches = $matchIds->isNotEmpty()
                ? LocalMatch::with(['teamA', 'teamB', 'tournament'])
                    ->whereIn('id', $matchIds)
                    ->orderByDesc('starts_at')
                    ->orderByDesc('id')
                    ->limit(30)
                    ->get()
                : collect();

            $profileUrl = $member->playerProfileUrl();
            $seoData = [
                'title' => ($member->player_name ?: 'Player') . ' — Player Profile | CricWire',
                'description' => 'View ' . ($member->player_name ?: 'player') . ' cricket stats and matches on CricWire.',
                'canonical' => $profileUrl,
            ];

            return view('livewire.pages.local-player-unverified', [
                'member' => $member,
                'profileUrl' => $profileUrl,
                'unverifiedStats' => [
                    'matches' => $matchIds->count(),
                    'runs' => (int) ($batRow->runs ?? 0),
                    'wickets' => (int) $wickets,
                    'fours' => (int) ($batRow->fours ?? 0),
                    'sixes' => (int) ($batRow->sixes ?? 0),
                ],
                'unverifiedMatches' => $unverifiedMatches,
            ])->title($seoData['title'])->layoutData(['seoData' => $seoData]);
        }

        $player = User::findOrFail($this->playerId);

        // Strictly hide phone, email, and auth secrets from everyone (including friends)
        $player->makeHidden(['phone', 'whatsapp_number', 'email', 'password', 'remember_token', 'google_id']);

        $viewer = Auth::user();
        $isOwner = $viewer && (int) $viewer->id === (int) $player->id;

        if ($player->hide_district && ! $isOwner) {
            $player->makeHidden(['city', 'city_id']);
        }

        // Friendship state
        $friendState = null;
        if ($viewer && ! $isOwner) {
            $friendship = Friendship::betweenUsers($viewer->id, $player->id)->first();
            if ($friendship) {
                if ($friendship->status === Friendship::STATUS_ACCEPTED) {
                    $friendState = 'friends';
                } elseif ($friendship->status === Friendship::STATUS_PENDING) {
                    $friendState = (int) $friendship->sender_id === (int) $viewer->id ? 'sent' : 'accept';
                }
            }
        }

        $canViewPreviousMatches = $isOwner || $friendState === 'friends';

        // Player's teams
        $memberRows = LocalTeamMember::where('user_id', $player->id)->get(['id', 'local_team_id']);
        $memberIds = $memberRows->pluck('id')->all();
        $memberTeamIds = $memberRows->pluck('local_team_id')->unique()->values()->all();

        $teams = LocalTeam::query()
            ->where(function ($q) use ($player) {
                $q->where('created_by', $player->id)
                    ->orWhere('created_by_user_id', $player->id)
                    ->orWhere('admin_user_id', $player->id)
                    ->orWhere('captain_user_id', $player->id)
                    ->orWhere('vice_captain_user_id', $player->id)
                    ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $player->id)->where('status', 'active'));
            })
            ->get();

        $playerTeamIds = array_values(array_unique(array_merge($memberTeamIds, $teams->pluck('id')->all())));

        // Gather all match IDs the player participated in
        $ballMatchIds = [];
        if (! empty($memberIds)) {
            $ballMatchIds = LocalBall::query()
                ->where(function ($q) use ($memberIds) {
                    $q->whereIn('striker_member_id', $memberIds)
                        ->orWhereIn('non_striker_member_id', $memberIds)
                        ->orWhereIn('bowler_member_id', $memberIds)
                        ->orWhereIn('dismissed_member_id', $memberIds)
                        ->orWhereIn('fielder_member_id', $memberIds);
                })
                ->distinct()
                ->pluck('local_match_id')
                ->all();
        }

        $roleMatchIds = LocalMatch::query()
            ->where(function ($q) use ($player, $memberIds) {
                $q->where('team_a_captain_id', $player->id)
                    ->orWhere('team_a_vice_captain_id', $player->id)
                    ->orWhere('team_b_captain_id', $player->id)
                    ->orWhere('team_b_vice_captain_id', $player->id)
                    ->orWhere('man_of_match_user_id', $player->id)
                    ->orWhere('man_of_the_match_player_id', $player->id);
                if (! empty($memberIds)) {
                    $q->orWhereIn('man_of_match_member_id', $memberIds);
                }
            })
            ->pluck('id')
            ->all();

        $allPlayedMatchIds = array_values(array_unique(array_merge($ballMatchIds, $roleMatchIds)));

        // Compute Played / Won / Lost record from completed/walkover matches
        $record = [
            'played' => 0,
            'won' => 0,
            'lost' => 0,
        ];

        $playedCompletedMatches = collect();
        if (! empty($allPlayedMatchIds)) {
            $playedCompletedMatches = LocalMatch::query()
                ->with(['teamA', 'teamB', 'winnerTeam', 'innings'])
                ->whereIn('id', $allPlayedMatchIds)
                ->whereIn('status', [LocalMatch::STATUS_COMPLETED, LocalMatch::STATUS_WALKOVER])
                ->orderByRaw('COALESCE(ended_at, starts_at, updated_at) DESC')
                ->get();

            $record['played'] = $playedCompletedMatches->count();

            foreach ($playedCompletedMatches as $m) {
                if (! $m->winner_team_id) {
                    continue;
                }

                $myTeamId = null;
                if ((int) $m->team_a_captain_id === (int) $player->id || (int) $m->team_a_vice_captain_id === (int) $player->id) {
                    $myTeamId = (int) $m->team_a_id;
                } elseif ((int) $m->team_b_captain_id === (int) $player->id || (int) $m->team_b_vice_captain_id === (int) $player->id) {
                    $myTeamId = (int) $m->team_b_id;
                } else {
                    $inA = in_array((int) $m->team_a_id, $playerTeamIds, true);
                    $inB = in_array((int) $m->team_b_id, $playerTeamIds, true);
                    if ($inA && ! $inB) {
                        $myTeamId = (int) $m->team_a_id;
                    } elseif ($inB && ! $inA) {
                        $myTeamId = (int) $m->team_b_id;
                    }
                }

                if ($myTeamId !== null) {
                    if ((int) $m->winner_team_id === $myTeamId) {
                        $record['won']++;
                    } else {
                        $record['lost']++;
                    }
                }
            }
        }

        // Previous 5 matches — ONLY exposed to friends or profile owner!
        $previousMatches = $canViewPreviousMatches
            ? $playedCompletedMatches->take(5)
            : collect();

        // Batting & Bowling Career Stats from LocalBall
        $battingStats = ['matches' => 0, 'runs' => 0, 'balls' => 0, 'fours' => 0, 'sixes' => 0, 'strike_rate' => 0.0];
        $bowlingStats = ['wickets' => 0, 'balls' => 0, 'runs_conceded' => 0, 'economy' => 0.0];

        if (! empty($memberIds)) {
            $batRows = LocalBall::whereIn('striker_member_id', $memberIds)->get(['local_match_id', 'runs', 'extra_type']);
            if ($batRows->isNotEmpty()) {
                $legalBalls = $batRows->filter(fn ($b) => ! in_array($b->extra_type, ['wide', 'wd'], true))->count();
                $totalRuns = (int) $batRows->sum('runs');
                $battingStats = [
                    'matches' => $batRows->pluck('local_match_id')->unique()->count(),
                    'runs' => $totalRuns,
                    'balls' => $legalBalls,
                    'fours' => $batRows->where('runs', 4)->count(),
                    'sixes' => $batRows->where('runs', 6)->count(),
                    'strike_rate' => $legalBalls > 0 ? round(($totalRuns / $legalBalls) * 100, 1) : 0.0,
                ];
            }

            $bowlRows = LocalBall::whereIn('bowler_member_id', $memberIds)->get(['local_match_id', 'runs', 'extras', 'extra_type', 'is_wicket', 'wicket_type']);
            if ($bowlRows->isNotEmpty()) {
                $legalBowlBalls = $bowlRows->filter(fn ($b) => ! in_array($b->extra_type, ['wide', 'wd', 'no_ball', 'nb'], true))->count();
                $runsConceded = (int) $bowlRows->sum(fn ($b) => (int) $b->runs + (in_array($b->extra_type, ['wide', 'wd', 'no_ball', 'nb'], true) ? (int) $b->extras : 0));
                $wickets = $bowlRows->where('is_wicket', true)->filter(fn ($b) => $b->wicket_type !== 'run_out')->count();
                $bowlingStats = [
                    'wickets' => $wickets,
                    'balls' => $legalBowlBalls,
                    'runs_conceded' => $runsConceded,
                    'economy' => $legalBowlBalls > 0 ? round(($runsConceded / ($legalBowlBalls / 6)), 2) : 0.0,
                ];
            }
        }

        // Man of the Match awards
        $momQuery = LocalMatch::with(['teamA', 'teamB'])
            ->where(function ($q) use ($player, $memberIds) {
                $q->where('man_of_match_user_id', $player->id)
                    ->orWhere('man_of_the_match_player_id', $player->id);
                if (! empty($memberIds)) {
                    $q->orWhereIn('man_of_match_member_id', $memberIds);
                }
            });

        $momCount = (clone $momQuery)->count();
        $momMatches = $momQuery->latest('ended_at')->take(10)->get();

        // Man of the Series awards
        $mosAwards = LocalTournamentAward::with('tournament')
            ->where('man_of_series_user_id', $player->id)
            ->latest()
            ->get();

        // Tournament Titles (Final wins by player's teams)
        $tournamentTitles = collect();
        if (! empty($playerTeamIds)) {
            $tournamentTitles = LocalMatch::with(['tournament', 'winnerTeam'])
                ->whereNotNull('tournament_id')
                ->where('status', LocalMatch::STATUS_COMPLETED)
                ->whereIn('winner_team_id', $playerTeamIds)
                ->where(function ($q) {
                    $q->whereRaw("LOWER(COALESCE(stage_type, '')) = ?", ['final'])
                        ->orWhere(function ($sub) {
                            $sub->whereRaw("LOWER(COALESCE(bracket_label, '')) LIKE ?", ['%final%'])
                                ->whereRaw("LOWER(COALESCE(bracket_label, '')) NOT LIKE ?", ['%semi%'])
                                ->whereRaw("LOWER(COALESCE(bracket_label, '')) NOT LIKE ?", ['%quarter%']);
                        });
                })
                ->latest('ended_at')
                ->get()
                ->unique('tournament_id')
                ->values();
        }

        $trophiesCount = $tournamentTitles->count() + $mosAwards->count();

        // Social media links (only if valid URL provided by player)
        $socialLinks = array_filter([
            'instagram' => $this->safeExternalUrl($player->instagram_url),
            'youtube' => $this->safeExternalUrl($player->youtube_url),
            'facebook' => $this->safeExternalUrl($player->facebook_url),
        ]);

        // Ratings
        $ratings = PlayerRating::with('rater')
            ->where('rated_user_id', $player->id)
            ->latest()
            ->take(10)
            ->get();

        $ratingSummary = PlayerRating::where('rated_user_id', $player->id)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $friendsCount = Friendship::query()
            ->where('status', Friendship::STATUS_ACCEPTED)
            ->where(function ($q) use ($player) {
                $q->where('sender_id', $player->id)->orWhere('receiver_id', $player->id);
            })
            ->count();

        // All matches (live, upcoming & completed) for the Matches tab
        $playerMatches = LocalMatch::query()
            ->with(['teamA', 'teamB', 'tournament', 'winnerTeam', 'innings', 'tossWinner'])
            ->where(function ($q) use ($allPlayedMatchIds, $playerTeamIds) {
                if (! empty($allPlayedMatchIds)) {
                    $q->whereIn('id', $allPlayedMatchIds);
                }
                if (! empty($playerTeamIds)) {
                    $q->orWhereIn('team_a_id', $playerTeamIds)
                        ->orWhereIn('team_b_id', $playerTeamIds);
                }
                if (empty($allPlayedMatchIds) && empty($playerTeamIds)) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderByRaw("CASE WHEN status IN ('live','innings_break','interrupted') THEN 0 WHEN status = 'scheduled' THEN 1 ELSE 2 END")
            ->orderByRaw('COALESCE(ended_at, starts_at, updated_at) DESC')
            ->limit(18)
            ->get();

        // Friends / Connections list for Connections tab
        $acceptedFriendIds = Friendship::query()
            ->where('status', Friendship::STATUS_ACCEPTED)
            ->where(function ($q) use ($player) {
                $q->where('sender_id', $player->id)->orWhere('receiver_id', $player->id);
            })
            ->get(['sender_id', 'receiver_id'])
            ->map(fn ($f) => (int) $f->sender_id === (int) $player->id ? (int) $f->receiver_id : (int) $f->sender_id)
            ->unique()
            ->values()
            ->all();

        $connections = ! empty($acceptedFriendIds)
            ? User::whereIn('id', $acceptedFriendIds)->select(['id', 'name', 'captain_username', 'playing_role', 'city', 'state'])->get()
            : collect();

        $seoData = [
            'title' => "{$player->name} — Player Profile | CricWire",
            'description' => "View {$player->name}'s cricket profile, stats, teams, trophies and titles on CricWire.",
            'canonical' => $player->playerProfileUrl(),
        ];

        return view('livewire.pages.local-player-show', [
            'seoData' => $seoData,
            'player' => $player,
            'isOwner' => $isOwner,
            'friendState' => $friendState,
            'friendsCount' => $friendsCount,
            'canViewPreviousMatches' => $canViewPreviousMatches,
            'previousMatches' => $previousMatches,
            'playerMatches' => $playerMatches,
            'connections' => $connections,
            'record' => $record,
            'teams' => $teams,
            'battingStats' => $battingStats,
            'bowlingStats' => $bowlingStats,
            'momCount' => $momCount,
            'momMatches' => $momMatches,
            'mosAwards' => $mosAwards,
            'tournamentTitles' => $tournamentTitles,
            'trophiesCount' => $trophiesCount,
            'socialLinks' => $socialLinks,
            'ratings' => $ratings,
            'ratingCount' => (int) ($ratingSummary->total ?? 0),
            'ratingAvg' => round((float) ($ratingSummary->avg_rating ?? 0), 1),
        ])->title($seoData['title'])->layoutData(['seoData' => $seoData]);
    }
}
