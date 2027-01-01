<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'captain_username',
        'email',
        'phone',
        'is_shadow',
        'password',
        'google_id',
        'avatar',
        'banner_path',
        'role',
        'last_login_at',
        'player_code',
        'referred_by_user_id',
        'referral_rewarded',
        'cric_gems',
        'login_streak',
        'last_streak_date',
        'battles_played',
        'battles_won',
        'state',
        'city',
        'hide_district',
        'age',
        'hide_age',
        'batting_style',
        'bowling_style',
        'playing_role',
        'instagram_url',
        'youtube_url',
        'facebook_url',
        'whatsapp_number',
        'phone_verified_at',
        'whatsapp_visibility',
        'is_local_blocked',
        'is_verified',
        'local_blocked_reason',
        'local_blocked_at',
        'local_blocked_by',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'referral_rewarded' => 'boolean',
            'cric_gems' => 'integer',
            'login_streak' => 'integer',
            'last_streak_date' => 'date:Y-m-d',
            'battles_played' => 'integer',
            'battles_won' => 'integer',
            'age' => 'integer',
            'is_shadow' => 'boolean',
            'hide_district' => 'boolean',
            'hide_age' => 'boolean',
            'is_verified' => 'boolean',
            'is_local_blocked' => 'boolean',
            'local_blocked_at' => 'datetime',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['admin', 'editor']);
    }

    public function newsArticles()
    {
        return $this->hasMany(NewsArticle::class, 'author_id');
    }

    public function pollVotes()
    {
        return $this->hasMany(PollVote::class);
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by_user_id');
    }

    public function gemTransactions()
    {
        return $this->hasMany(CricGemTransaction::class);
    }

    public function sentFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'sender_id');
    }

    public function receivedFriendRequests()
    {
        return $this->hasMany(Friendship::class, 'receiver_id');
    }

    public function userNotifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function articleComments()
    {
        return $this->hasMany(ArticleComment::class);
    }

    public function articleCommentLikes()
    {
        return $this->hasMany(ArticleCommentLike::class);
    }

    /**
     * Display username for Captain vs Captain battles, falling back to display name.
     */
    public function captainDisplayName(): string
    {
        $username = trim((string) ($this->captain_username ?? ''));
        if ($username !== '') {
            return $username;
        }

        return trim((string) ($this->name ?? '')) ?: 'Player';
    }

    /**
     * Prefixed Captain label (e.g., "Captain KingKohli_99").
     */
    public function captainTitle(): string
    {
        return 'Captain ' . $this->captainDisplayName();
    }

    public function organizerProfile()
    {
        return $this->hasOne(LocalOrganizerProfile::class, 'user_id');
    }

    public function roles()
    {
        return $this->hasMany(LocalUserRole::class);
    }

    public function hasRole(string $role): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('role', $role);
        }

        return $this->roles()->where('role', $role)->exists();
    }

    public function hasAnyRole(array $roles): bool
    {
        if (empty($roles)) {
            return false;
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles->whereIn('role', $roles)->isNotEmpty();
        }

        return $this->roles()->whereIn('role', $roles)->exists();
    }

    public function isLocalBlocked(): bool
    {
        return (bool) ($this->is_local_blocked ?? false);
    }

    public function localBlockedMessage(): string
    {
        $reason = $this->local_blocked_reason ?: 'Policy violation';

        return "Your Local Cricket organizer/creator privileges have been suspended by CricWire Admin due to policy violations. Reason: {$reason}.";
    }

    public function localUserRoles()
    {
        return $this->hasMany(LocalUserRole::class);
    }

    public function localTournaments()
    {
        return $this->hasMany(LocalTournament::class, 'organizer_id');
    }

    public function localMatches()
    {
        return $this->hasMany(LocalMatch::class, 'created_by_user_id');
    }

    public function localTeamMembers()
    {
        return $this->hasMany(LocalTeamMember::class, 'user_id');
    }

    public function playerRatingsReceived()
    {
        return $this->hasMany(PlayerRating::class, 'rated_user_id');
    }

    public function playerRatingsGiven()
    {
        return $this->hasMany(PlayerRating::class, 'rater_id');
    }

    public function contactRequestsSent()
    {
        return $this->hasMany(ContactRequest::class, 'requester_id');
    }

    public function contactRequestsReceived()
    {
        return $this->hasMany(ContactRequest::class, 'receiver_id');
    }

    public function avatarUrl(): string
    {
        return \App\Services\ProfileCompletionService::avatarUrl($this);
    }

    public function bannerUrl(): ?string
    {
        $path = trim((string) ($this->banner_path ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    }

    public function playerDistrictSlug(): string
    {
        return \Illuminate\Support\Str::slug($this->city ?: 'india') ?: 'india';
    }

    public function playerNameSlug(): string
    {
        return \Illuminate\Support\Str::slug($this->name ?: 'player') ?: 'player';
    }

    public function playerProfileUrl(): string
    {
        return route('local-cricket.players.show.seo', [
            'district' => $this->playerDistrictSlug(),
            'playername' => $this->playerNameSlug(),
            'id' => $this->id,
        ]);
    }

    public function scorerProfileUrl(): string
    {
        return route('local-cricket.scorer.show.seo', [
            'district' => $this->playerDistrictSlug(),
            'scorername' => $this->playerNameSlug(),
            'id' => $this->id,
        ]);
    }

    public function hasUploadedAvatar(): bool
    {
        return \App\Services\ProfileCompletionService::hasUploadedPhoto($this);
    }

    /**
     * @return array{percentage: int, completed: int, total: int, is_complete: bool, missing: array<int, string>, next_missing: ?string}
     */
    public function profileCompletion(): array
    {
        return app(\App\Services\ProfileCompletionService::class)->calculate($this);
    }
}
