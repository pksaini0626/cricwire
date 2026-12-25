<?php

namespace App\Livewire\Pages;

use App\Mail\ContactRequestMail;
use App\Models\ContactRequest;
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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalPlayerShow extends Component
{
    public int $playerId;
    public string $identifier;

    // Rating form
    public int $ratingScore = 5;
    public string $ratingReview = '';
    public ?string $ratingFeedback = null;

    // Contact request form
    public string $contactNote = '';
    public ?string $contactFeedback = null;
    public ?string $contactError = null;
    public ?string $friendFeedback = null;

    public function mount(string $identifier): void
    {
        $this->identifier = $identifier;

        $player = User::query()
            ->when(
                ctype_digit($identifier),
                fn ($q) => $q->where('id', (int) $identifier),
                fn ($q) => $q->where('captain_username', $identifier)
            )
            ->firstOrFail();

        $this->playerId = $player->id;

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
        if (!$viewer) {
            $this->redirect(route('google.redirect', ['intended' => route('local-cricket.players.show', ['identifier' => $this->identifier], false)]));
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

    public function requestContactInfo(): void
    {
        $this->contactFeedback = null;
        $this->contactError = null;

        $viewer = Auth::user();
        if (!$viewer) {
            $this->redirect(route('google.redirect', ['intended' => route('local-cricket.players.show', ['identifier' => $this->identifier], false)]));
            return;
        }

        if ($viewer->id === $this->playerId) {
            $this->contactError = 'You cannot request contact information from yourself.';
            return;
        }

        $rateKey = 'lc-contact-req:' . $viewer->id;
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $this->contactError = 'Too many contact requests. Please wait a few minutes.';
            return;
        }

        $player = User::findOrFail($this->playerId);
        if (empty($player->whatsapp_number)) {
            $this->contactError = 'This player has not added a contact number yet.';
            return;
        }

        $existingPending = ContactRequest::where('requester_id', $viewer->id)
            ->where('receiver_id', $this->playerId)
            ->where('status', ContactRequest::STATUS_PENDING)
            ->exists();

        if ($existingPending) {
            $this->contactError = 'You already have a pending contact request for this player.';
            return;
        }

        $existingAccepted = ContactRequest::where('requester_id', $viewer->id)
            ->where('receiver_id', $this->playerId)
            ->where('status', ContactRequest::STATUS_ACCEPTED)
            ->exists();

        if ($existingAccepted) {
            $this->contactFeedback = 'Your request is already accepted.';
            return;
        }

        $validated = $this->validate([
            'contactNote' => ['nullable', 'string', 'max:300'],
        ]);

        RateLimiter::hit($rateKey, 600);

        $note = trim((string) ($validated['contactNote'] ?? '')) ?: null;

        ContactRequest::create([
            'requester_id' => $viewer->id,
            'receiver_id' => $this->playerId,
            'status' => ContactRequest::STATUS_PENDING,
            'message' => $note,
        ]);

        $profileUrl = route('local-cricket.players.show', ['identifier' => $player->captain_username ?: $player->id]);

        // In-app notification
        try {
            UserNotification::create([
                'user_id' => $player->id,
                'type' => 'contact_request',
                'title' => 'Contact Information Request',
                'body' => "{$viewer->name} requested your contact number on CricWire.",
                'action_url' => route('local-cricket.players.show', ['identifier' => $player->captain_username ?: $player->id], false),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ContactRequest in-app notification failed: ' . $e->getMessage());
        }

        // Email notification (non-blocking on failure)
        if (!empty($player->email)) {
            try {
                Mail::to($player->email)->send(new ContactRequestMail($viewer, $player, $note, $profileUrl));
            } catch (\Throwable $e) {
                Log::warning('ContactRequestMail failed: ' . $e->getMessage());
            }
        }

        $this->contactNote = '';
        $this->contactFeedback = 'Contact request sent! You will be notified if accepted.';
    }

    public function respondContactRequest(int $requestId, string $decision): void
    {
        $viewer = Auth::user();
        if (!$viewer || $viewer->id !== $this->playerId) {
            abort(403);
        }

        $req = ContactRequest::where('id', $requestId)
            ->where('receiver_id', $viewer->id)
            ->firstOrFail();

        if ($decision === 'accept' && $req->status === ContactRequest::STATUS_PENDING) {
            $req->update(['status' => ContactRequest::STATUS_ACCEPTED, 'responded_at' => now()]);
            try {
                UserNotification::create([
                    'user_id' => $req->requester_id,
                    'type' => 'contact_request_accepted',
                    'title' => 'Contact Request Accepted',
                    'body' => "{$viewer->name} accepted your contact information request.",
                    'action_url' => route('local-cricket.players.show', ['identifier' => $viewer->captain_username ?: $viewer->id], false),
                ]);
            } catch (\Throwable $e) {}
            $this->contactFeedback = 'Contact request accepted.';
        } elseif ($decision === 'reject' && $req->status === ContactRequest::STATUS_PENDING) {
            $req->update(['status' => ContactRequest::STATUS_REJECTED, 'responded_at' => now()]);
            $this->contactFeedback = 'Contact request rejected.';
        } elseif ($decision === 'revoke' && $req->status === ContactRequest::STATUS_ACCEPTED) {
            $req->update(['status' => ContactRequest::STATUS_REVOKED, 'revoked_at' => now()]);
            $this->contactFeedback = 'Contact access revoked. Number is now hidden.';
        }
    }

    public function sendFriendRequest(): void
    {
        $viewer = Auth::user();
        if (!$viewer) {
            $this->redirect(route('google.redirect', ['intended' => route('local-cricket.players.show', ['identifier' => $this->identifier], false)]));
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
            if ($existing->status === Friendship::STATUS_PENDING && $existing->receiver_id === $viewer->id) {
                $existing->update(['status' => Friendship::STATUS_ACCEPTED, 'accepted_at' => now()]);
                $this->friendFeedback = 'Friend request accepted!';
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
        } catch (\Throwable $e) {}

        $this->friendFeedback = 'Friend request sent!';
    }

    public function render()
    {
        $player = User::findOrFail($this->playerId);
        // Never leak sensitive fields
        $player->makeHidden(['whatsapp_number', 'email', 'password', 'remember_token', 'google_id']);

        $viewer = Auth::user();
        $isOwner = $viewer && $viewer->id === $player->id;

        if ($player->hide_district && !$isOwner) {
            $player->makeHidden(['city', 'city_id']);
        }

        // Contact Information visibility: ONLY owner or accepted requester!
        $viewerContactRequest = null;
        $revealedContactNumber = null;
        $hasContactNumber = !empty($player->getAttributes()['whatsapp_number'] ?? null);

        if ($isOwner) {
            $revealedContactNumber = $player->getAttributes()['whatsapp_number'] ?? null;
        } elseif ($viewer) {
            $viewerContactRequest = ContactRequest::where('requester_id', $viewer->id)
                ->where('receiver_id', $player->id)
                ->latest()
                ->first();

            if ($viewerContactRequest && $viewerContactRequest->status === ContactRequest::STATUS_ACCEPTED) {
                $revealedContactNumber = $player->getAttributes()['whatsapp_number'] ?? null;
            }
        }

        $ownerContactRequests = $isOwner
            ? ContactRequest::with('requester')
                ->where('receiver_id', $player->id)
                ->whereIn('status', [ContactRequest::STATUS_PENDING, ContactRequest::STATUS_ACCEPTED])
                ->latest()
                ->get()
            : collect();

        // Friendship status
        $friendState = null;
        if ($viewer && !$isOwner) {
            $f = Friendship::betweenUsers($viewer->id, $player->id)->first();
            if ($f) {
                if ($f->status === Friendship::STATUS_ACCEPTED) {
                    $friendState = 'friends';
                } elseif ($f->status === Friendship::STATUS_PENDING) {
                    $friendState = $f->sender_id === $viewer->id ? 'sent' : 'accept';
                }
            }
        }

        // Teams
        $memberIds = LocalTeamMember::where('user_id', $player->id)->pluck('id')->all();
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

        // Career Stats from LocalBall
        $battingStats = ['matches' => 0, 'runs' => 0, 'balls' => 0, 'fours' => 0, 'sixes' => 0, 'strike_rate' => 0.0];
        $bowlingStats = ['wickets' => 0, 'balls' => 0, 'runs_conceded' => 0, 'economy' => 0.0];
        $recentMatches = collect();

        if (!empty($memberIds)) {
            $batRows = LocalBall::whereIn('striker_member_id', $memberIds)->get(['local_match_id', 'runs', 'extra_type']);
            if ($batRows->isNotEmpty()) {
                $legalBalls = $batRows->filter(fn ($b) => !in_array($b->extra_type, ['wide', 'wd'], true))->count();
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
                $legalBowlBalls = $bowlRows->filter(fn ($b) => !in_array($b->extra_type, ['wide', 'wd', 'no_ball', 'nb'], true))->count();
                $runsConceded = (int) $bowlRows->sum(fn ($b) => (int) $b->runs + (in_array($b->extra_type, ['wide', 'wd', 'no_ball', 'nb'], true) ? (int) $b->extras : 0));
                $wickets = $bowlRows->where('is_wicket', true)->filter(fn ($b) => $b->wicket_type !== 'run_out')->count();
                $bowlingStats = [
                    'wickets' => $wickets,
                    'balls' => $legalBowlBalls,
                    'runs_conceded' => $runsConceded,
                    'economy' => $legalBowlBalls > 0 ? round(($runsConceded / ($legalBowlBalls / 6)), 2) : 0.0,
                ];
            }

            $recentMatchIds = LocalBall::whereIn('striker_member_id', $memberIds)
                ->orWhereIn('bowler_member_id', $memberIds)
                ->distinct()
                ->pluck('local_match_id')
                ->take(10)
                ->all();

            if (!empty($recentMatchIds)) {
                $recentMatches = LocalMatch::with(['teamA', 'teamB'])
                    ->whereIn('id', $recentMatchIds)
                    ->latest('starts_at')
                    ->take(5)
                    ->get();
            }
        }

        // Trophies & Awards
        $momMatches = LocalMatch::with(['teamA', 'teamB'])
            ->where(function ($q) use ($player, $memberIds) {
                $q->where('man_of_match_user_id', $player->id)
                    ->orWhere('man_of_the_match_player_id', $player->id);
                if (!empty($memberIds)) {
                    $q->orWhereIn('man_of_match_member_id', $memberIds);
                }
            })
            ->latest('ended_at')
            ->take(10)
            ->get();

        $mosAwards = LocalTournamentAward::with('tournament')
            ->where('man_of_series_user_id', $player->id)
            ->latest()
            ->get();

        // Ratings
        $ratings = PlayerRating::with('rater')
            ->where('rated_user_id', $player->id)
            ->latest()
            ->take(10)
            ->get();

        $ratingSummary = PlayerRating::where('rated_user_id', $player->id)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $seoData = [
            'title' => "{$player->name} — Local Cricket Player Profile | CricWire",
            'description' => "View {$player->name}'s local cricket profile, career stats, teams, trophies and player ratings on CricWire.",
            'canonical' => route('local-cricket.players.show', ['identifier' => $player->captain_username ?: $player->id]),
        ];

        return view('livewire.pages.local-player-show', [
            'seoData' => $seoData,
            'player' => $player,
            'isOwner' => $isOwner,
            'hasContactNumber' => $hasContactNumber,
            'revealedContactNumber' => $revealedContactNumber,
            'viewerContactRequest' => $viewerContactRequest,
            'ownerContactRequests' => $ownerContactRequests,
            'friendState' => $friendState,
            'teams' => $teams,
            'battingStats' => $battingStats,
            'bowlingStats' => $bowlingStats,
            'recentMatches' => $recentMatches,
            'momMatches' => $momMatches,
            'mosAwards' => $mosAwards,
            'ratings' => $ratings,
            'ratingCount' => (int) ($ratingSummary->total ?? 0),
            'ratingAvg' => round((float) ($ratingSummary->avg_rating ?? 0), 1),
        ])->title($seoData['title'])->layoutData(['seoData' => $seoData]);
    }
}
