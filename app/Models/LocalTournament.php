<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LocalTournament extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'open' => 'Open',
        'corporate' => 'Corporate',
        'community' => 'Community',
        'school' => 'School',
        'college' => 'College',
        'box' => 'Box Cricket',
        'series' => 'Series',
        'town' => 'Town',
        'other' => 'Other',
    ];

    public const BALL_TYPES = [
        'leather' => 'Leather',
        'tennis' => 'Tennis',
        'other' => 'Other',
    ];

    public const PITCH_TYPES = [
        'turf' => 'Turf',
        'regular' => 'Regular',
        'cement' => 'Cement',
        'astroturf' => 'Astroturf',
        'rough' => 'Rough',
        'matting' => 'Matting',
    ];

    public const JOIN_MODES = [
        'public' => 'Public Apply',
        'invite_only' => 'Invite Link Only',
        'both' => 'Public & Invite Link',
    ];

    public const CONTACT_VISIBILITIES = [
        'everyone' => 'Everyone (Public)',
        'logged_in' => 'Logged-in Users Only',
        'hidden' => 'Hidden',
    ];

    protected $fillable = [
        'organizer_id',
        'name',
        'slug',
        'category',
        'ball_type',
        'match_type',
        'pitch_type',
        'state',
        'city',
        'state_id',
        'city_id',
        'ground_name',
        'ground_city',
        'ground_address',
        'tournament_rules',
        'organizer_names',
        'organizer_contact_number',
        'organizer_contact_name',
        'organizer_contact_visibility',
        'organizer_cricwire_id',
        'umpires',
        'prizes',
        'banner_path',
        'logo_path',
        'start_date',
        'end_date',
        'entry_deadline',
        'registration_closed_at',
        'published_notified_at',
        'match_timing',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'max_overs',
        'players_per_side',
        'max_teams',
        'join_mode',
        'invite_token',
        'invite_revoked_at',
        'max_balls',
        'pairs_count',
        'overs_per_pair',
        'format_type',
        'points_config',
        'share_abandoned_no_result_points',
        'tiebreaker_order',
        'qualifiers_per_group',
        'entry_fee_amount',
        'entry_fee_upi_id',
        'entry_fee_qr_path',
        'plan_tier',
        'default_scoring_delay_seconds',
    ];

    protected function casts(): array
    {
        return [
            'organizer_names' => 'array',
            'umpires' => 'array',
            'prizes' => 'array',
            'points_config' => 'array',
            'share_abandoned_no_result_points' => 'boolean',
            'tiebreaker_order' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'entry_deadline' => 'datetime',
            'registration_closed_at' => 'datetime',
            'published_notified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'invite_revoked_at' => 'datetime',
            'max_overs' => 'integer',
            'players_per_side' => 'integer',
            'max_teams' => 'integer',
            'max_balls' => 'integer',
            'pairs_count' => 'integer',
            'overs_per_pair' => 'integer',
            'entry_fee_amount' => 'integer',
            'default_scoring_delay_seconds' => 'integer',
            'qualifiers_per_group' => 'integer',
        ];
    }

    public function isEntryClosed(): bool
    {
        if ($this->registration_closed_at !== null) {
            return true;
        }
        if (in_array($this->status, ['draft', 'cancelled', 'completed'], true)) {
            return true;
        }

        return $this->entry_deadline !== null && now()->greaterThan($this->entry_deadline);
    }

    public function activeApprovedTeamsCount(): int
    {
        if ($this->relationLoaded('teams')) {
            return $this->teams->filter(function ($t) {
                $st = $t->pivot->status ?? 'active';
                return !in_array($st, ['removed', 'withdrawn', 'rejected'], true);
            })->count();
        }

        return $this->teams()
            ->where(function ($q) {
                $q->whereNull('local_tournament_teams.status')
                    ->orWhereNotIn('local_tournament_teams.status', ['removed', 'withdrawn', 'rejected']);
            })
            ->count();
    }

    public function slotsLeft(): ?int
    {
        if ($this->max_teams === null) {
            return null;
        }

        return max(0, (int) $this->max_teams - $this->activeApprovedTeamsCount());
    }

    public function isSlotsFull(): bool
    {
        $left = $this->slotsLeft();
        return $left !== null && $left <= 0;
    }

    public function canViewOrganizerContact(?User $user): bool
    {
        $visibility = $this->organizer_contact_visibility ?: 'logged_in';
        if ($visibility === 'hidden') {
            return false;
        }
        if ($visibility === 'everyone') {
            return true;
        }

        return $user !== null;
    }

    public function hasValidInviteToken(?string $token): bool
    {
        if (!$token || !$this->invite_token || $this->invite_revoked_at !== null) {
            return false;
        }

        return hash_equals((string) $this->invite_token, (string) $token);
    }

    public function isInviteOnly(): bool
    {
        return ($this->join_mode ?? 'public') === 'invite_only';
    }

    public function canManage(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ((int) $user->id === (int) $this->organizer_id) {
            return true;
        }

        return \Illuminate\Support\Facades\Schema::hasTable('local_tournament_staff')
            && $this->staff()
                ->where('user_id', $user->id)
                ->where('role', 'co_organiser')
                ->exists();
    }

    public function shareText(): string
    {
        $parts = [
            $this->name,
            $this->ground_city ?: $this->city,
            $this->start_date ? $this->start_date->format('d M Y') : null,
            $this->max_overs ? "{$this->max_overs} overs" : null,
            ucfirst((string) $this->ball_type) . ' ball',
            $this->entry_fee_amount > 0 ? "Entry Fee: Rs. {$this->entry_fee_amount}" : 'Free Entry',
        ];
        $slotsLeft = $this->slotsLeft();
        if ($slotsLeft !== null) {
            $parts[] = "{$slotsLeft} slots left";
        }
        $url = $this->invite_token && !$this->invite_revoked_at
            ? route('local-cricket.tournaments.show', ['slug' => $this->slug, 'invite' => $this->invite_token])
            : route('local-cricket.tournaments.show', $this->slug);

        return implode(' | ', array_filter($parts)) . "\n" . $url;
    }

    public static function formatTelLink(?string $number): ?string
    {
        if (!$number) {
            return null;
        }
        $clean = preg_replace('/[^\d+]/', '', $number);
        return $clean !== '' ? "tel:{$clean}" : null;
    }

    public static function formatWhatsAppLink(?string $number, ?string $text = null): ?string
    {
        if (!$number) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $number);
        if (strlen($digits) === 10) {
            $digits = '91' . $digits;
        }
        if ($digits === '') {
            return null;
        }
        $url = "https://wa.me/{$digits}";
        if ($text) {
            $url .= '?text=' . urlencode($text);
        }

        return $url;
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function teamInvites(): HasMany
    {
        return $this->hasMany(LocalTeamInvite::class, 'local_tournament_id');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(LocalTournamentJoinRequest::class, 'local_tournament_id');
    }



    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(LocalTeam::class, 'local_tournament_teams', 'local_tournament_id', 'local_team_id')
            ->withPivot([
                'id',
                'captain_user_id',
                'vice_captain_user_id',
                'coach_name',
                'selected_player_ids',
                'group_id',
                'source',
                'withdrawal_reason',
                'withdrawal_requested_at',
                'removed_reason',
                'removed_at',
                'status',
                'rejection_reason',
                'entry_fee_status',
                'entry_fee_confirmed_at',
                'entry_fee_ref',
                'matches_played',
                'wins',
                'losses',
                'ties',
                'no_results',
                'points',
                'net_run_rate',
                'total_runs_scored',
                'total_balls_faced',
                'total_runs_conceded',
                'total_balls_bowled',
            ])
            ->withTimestamps();
    }

    public function groups(): HasMany
    {
        return $this->hasMany(LocalTournamentGroup::class, 'local_tournament_id')->orderBy('display_order');
    }

    public function squads(): HasMany
    {
        return $this->hasMany(LocalTournamentSquad::class, 'local_tournament_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(LocalTournamentStaff::class, 'local_tournament_id');
    }

    public function teamInvitations(): HasMany
    {
        return $this->hasMany(LocalTournamentTeamInvitation::class, 'local_tournament_id');
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(LocalTournamentSponsor::class, 'local_tournament_id')->orderBy('display_order');
    }

    public function followers(): HasMany
    {
        return $this->hasMany(LocalTournamentFollower::class, 'local_tournament_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(LocalMatch::class, 'tournament_id');
    }

    public function award(): HasOne
    {
        return $this->hasOne(LocalTournamentAward::class, 'local_tournament_id');
    }
}
