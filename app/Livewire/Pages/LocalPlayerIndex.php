<?php

namespace App\Livewire\Pages;

use App\Models\City;
use App\Models\Friendship;
use App\Models\State;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\LocalPlayerStatsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Local Cricket Players Directory | CricWire')]
class LocalPlayerIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $state = '';

    #[Url]
    public string $district = '';

    #[Url]
    public string $role = '';

    #[Url]
    public string $sort = 'rating';

    #[Url]
    public int $perPage = 12;

    public ?string $feedback = null;

    public function mount(\App\Services\LocalCricketLocationService $locationService): void
    {
        if (! request()->hasAny(['state', 'district', 'search'])) {
            $resolved = $locationService->resolve(request(), Auth::user());
            if ($this->state === '' && ! empty($resolved['state'])) {
                $this->state = (string) $resolved['state'];
            }
            if ($this->district === '' && ! empty($resolved['district'])) {
                $this->district = (string) $resolved['district'];
            }
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingState(): void { $this->district = ''; $this->resetPage(); }
    public function updatingDistrict(): void { $this->resetPage(); }
    public function updatingRole(): void { $this->resetPage(); }
    public function updatingSort(): void { $this->resetPage(); }
    public function updatingPerPage(): void { $this->resetPage(); }

    #[Computed]
    public function states(): Collection
    {
        return State::cachedAll();
    }

    #[Computed]
    public function districts(): Collection
    {
        if ($this->state === '') {
            return collect();
        }
        $stateModel = $this->states->firstWhere('name', $this->state);
        return $stateModel ? City::cachedForState($stateModel->id) : collect();
    }

    public function sendFriendRequest(int $targetUserId): void
    {
        $user = Auth::user();
        if (!$user) {
            $this->redirect(route('google.redirect', ['intended' => route('local-cricket.players.index', [], false)]));
            return;
        }
        if ($user->id === $targetUserId) {
            return;
        }

        $key = 'lc-friend-req:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->feedback = 'Too many friend requests. Please wait a moment.';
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
                $existing->update(['status' => Friendship::STATUS_ACCEPTED, 'accepted_at' => now()]);
                $this->feedback = "You are now friends with {$target->name}.";
            } elseif ($existing->status === Friendship::STATUS_DECLINED) {
                $existing->update([
                    'sender_id' => $user->id,
                    'receiver_id' => $targetUserId,
                    'status' => Friendship::STATUS_PENDING,
                    'accepted_at' => null,
                ]);
                $this->feedback = "Friend request sent to {$target->name}.";
            }
            return;
        }

        Friendship::create([
            'sender_id' => $user->id,
            'receiver_id' => $targetUserId,
            'status' => Friendship::STATUS_PENDING,
        ]);

        try {
            UserNotification::create([
                'user_id' => $target->id,
                'type' => 'friend_request',
                'title' => 'New Friend Request',
                'body' => "{$user->name} sent you a friend request on CricWire.",
                'action_url' => route('local-cricket.landing', [], false) . '#personal-hub',
            ]);
        } catch (\Throwable $e) {}

        $this->feedback = "Friend request sent to {$target->name}.";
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
            $friendship->update(['status' => Friendship::STATUS_ACCEPTED, 'accepted_at' => now()]);
            $this->feedback = 'Friend request accepted.';
        }
    }

    public function render()
    {
        $user = Auth::user();

        $query = User::query()
            ->withAvg('playerRatingsReceived', 'rating')
            ->withCount('playerRatingsReceived')
            ->whereNotNull('playing_role')
            ->where('playing_role', '!=', '')
            ->where('is_local_blocked', false);

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('captain_username', 'like', $term);
            });
        }

        if ($this->state !== '') {
            $query->where('state', $this->state);
        }

        if ($this->district !== '') {
            // Respect hide_district privacy setting
            $query->where('hide_district', false)->where('city', $this->district);
        }

        if ($this->role !== '') {
            $query->where('playing_role', $this->role);
        }

        if ($this->sort === 'recent') {
            $query->latest();
        } else {
            $query->orderByDesc('player_ratings_received_avg_rating')
                ->orderByDesc('player_ratings_received_count')
                ->latest();
        }

        $perPage = in_array((int) $this->perPage, [12, 24, 48], true) ? (int) $this->perPage : 12;
        $this->perPage = $perPage;

        $players = $query->paginate($perPage);

        $playerIds = $players->pluck('id')->map(fn ($id) => (int) $id)->all();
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

        $seoData = [
            'title' => 'Local Cricket Players Near You | CricWire',
            'description' => 'Find local cricket players, batsmen, bowlers, all-rounders and wicket keepers across India on CricWire.',
            'canonical' => route('local-cricket.players.index'),
        ];

        return view('livewire.pages.local-player-index', [
            'seoData' => $seoData,
            'players' => $players,
            'playerRecords' => $playerRecords,
            'friendStates' => $friendStates,
        ])->layoutData(['seoData' => $seoData]);
    }
}
