<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class LocalMatch extends Model
{
    public const SOURCE_CHALLENGE = 'challenge';
    public const SOURCE_TOURNAMENT = 'tournament';

    public const STATUS_VENUE_PENDING = 'venue_pending';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_LIVE = 'live';
    public const STATUS_INNINGS_BREAK = 'innings_break';
    public const STATUS_PENDING_CONFIRMATION = 'pending_confirmation';
    public const STATUS_DISPUTED = 'disputed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const TOSS_PENDING = 'pending';
    public const TOSS_COMPLETED = 'completed';

    protected $fillable = [
        'source_type',
        'source_id',
        'public_id',
        'slug',
        'organizer_id',
        'creator_id',
        'tournament_id',
        'team_a_id',
        'team_b_id',
        'team_a_captain_id',
        'team_a_vice_captain_id',
        'team_b_captain_id',
        'team_b_vice_captain_id',
        'ground_name',
        'ground_address',
        'ground_city',
        'state',
        'city',
        'pitch_type',
        'ball_type',
        'organizer_contact_number',
        'organizer_cricwire_id',
        'match_type',
        'overs',
        'max_overs',
        'players_per_side',
        'match_rules',
        'prizes',
        'max_balls',
        'pairs_count',
        'overs_per_pair',
        'status',
        'winner_team_id',
        'margin_type',
        'margin_value',
        'balls_remaining',
        'result_text',
        'captain_a_confirmed_at',
        'captain_b_confirmed_at',
        'disputed_by_user_id',
        'dispute_reason',
        'disputed_at',
        'stats_applied_at',
        'toss_status',
        'toss_winner_team_id',
        'toss_decision',
        'toss_scheduled_at',
        'umpire_1',
        'umpire_2',
        'reserve_umpire',
        'scorer_id',
        'scorer_invite_token',
        'scorer_invite_pin',
        'overlay_token',
        'overlay_token_rotated_at',
        'overlay_version',
        'scheduled_at',
        'captain_reminder_sent_at',
        'starts_at',
        'match_timing',
        'ended_at',
        'man_of_match_user_id',
        'man_of_the_match_player_id',
        'man_of_match_member_id',
        'sponsor_name',
        'sponsor_logo',
        'streaming_url',
        'streaming_video_id',
        'streaming_channel_name',
        'streaming_added_by_user_id',
        'streaming_updated_at',
        'streaming_consent',
        'streaming_consent_at',
        'cancellation_reason',
        'cancelled_by_user_id',
        'cancelled_at',
        'is_late_cancellation',
        'prize_winners',
        'last_edited_by_user_id',
        'last_edited_at',
        'is_edit_unlocked',
        'unlock_reason',
    ];

    protected function casts(): array
    {
        return [
            'overs' => 'integer',
            'max_overs' => 'integer',
            'players_per_side' => 'integer',
            'max_balls' => 'integer',
            'pairs_count' => 'integer',
            'overs_per_pair' => 'integer',
            'winner_team_id' => 'integer',
            'margin_value' => 'integer',
            'balls_remaining' => 'integer',
            'captain_a_confirmed_at' => 'datetime',
            'captain_b_confirmed_at' => 'datetime',
            'disputed_at' => 'datetime',
            'stats_applied_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'captain_reminder_sent_at' => 'datetime',
            'toss_scheduled_at' => 'datetime',
            'starts_at' => 'datetime',
            'ended_at' => 'datetime',
            'last_edited_at' => 'datetime',
            'streaming_updated_at' => 'datetime',
            'streaming_consent' => 'boolean',
            'streaming_consent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_late_cancellation' => 'boolean',
            'is_edit_unlocked' => 'boolean',
            'overlay_token_rotated_at' => 'datetime',
            'overlay_version' => 'integer',
            'prizes' => 'array',
            'prize_winners' => 'array',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'tournament_id');
    }

    public function teamA(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'team_a_id');
    }

    public function teamB(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'team_b_id');
    }

    public function teamACaptain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_a_captain_id');
    }

    public function teamAViceCaptain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_a_vice_captain_id');
    }

    public function teamBCaptain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_b_captain_id');
    }

    public function teamBViceCaptain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_b_vice_captain_id');
    }

    public function manOfMatch(): BelongsTo
    {
        return $this->belongsTo(User::class, 'man_of_match_user_id');
    }

    public function lastEditedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by_user_id');
    }

    public function edits(): HasMany
    {
        return $this->hasMany(LocalMatchEdit::class, 'local_match_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(LocalMatchUpdate::class, 'local_match_id');
    }

    public function scorers(): HasMany
    {
        return $this->hasMany(LocalMatchScorer::class, 'local_match_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function scorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scorer_id');
    }

    public function manOfTheMatchPlayer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'man_of_the_match_player_id');
    }

    public function manOfTheMatchMember(): BelongsTo
    {
        return $this->belongsTo(LocalTeamMember::class, 'man_of_match_member_id');
    }

    /**
     * Resolve Man of the Match display data with backward compatibility for legacy user-based columns.
     *
     * @return array{name: string, is_verified: bool, member: ?LocalTeamMember, user: ?User}|null
     */
    public function resolveManOfTheMatch(): ?array
    {
        if ($this->man_of_match_member_id) {
            $member = $this->relationLoaded('manOfTheMatchMember')
                ? $this->manOfTheMatchMember
                : $this->manOfTheMatchMember()->with('user')->first();

            if ($member) {
                $name = trim((string) ($member->player_name ?: ($member->user?->name ?? '')));
                return [
                    'name' => $name !== '' ? $name : 'Player',
                    'is_verified' => (bool) ($member->user_id && $member->is_verified),
                    'member' => $member,
                    'user' => $member->user,
                ];
            }
        }

        if ($this->man_of_the_match_player_id) {
            $user = $this->relationLoaded('manOfTheMatchPlayer')
                ? $this->manOfTheMatchPlayer
                : $this->manOfTheMatchPlayer()->first();

            if ($user) {
                return [
                    'name' => $user->name,
                    'is_verified' => true,
                    'member' => null,
                    'user' => $user,
                ];
            }
        }

        if ($this->man_of_match_user_id) {
            $user = $this->relationLoaded('manOfMatch')
                ? $this->manOfMatch
                : $this->manOfMatch()->first();

            if ($user) {
                return [
                    'name' => $user->name,
                    'is_verified' => true,
                    'member' => null,
                    'user' => $user,
                ];
            }
        }

        return null;
    }

    public function innings(): HasMany
    {
        return $this->hasMany(LocalInning::class, 'local_match_id');
    }

    public function tossWinner(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'toss_winner_team_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'winner_team_id');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(LocalMatchChangeRequest::class, 'local_match_id');
    }

    public function pendingChangeRequest(): HasOne
    {
        return $this->hasOne(LocalMatchChangeRequest::class, 'local_match_id')
            ->where('status', LocalMatchChangeRequest::STATUS_PENDING)
            ->latestOfMany();
    }

    public function streamReports(): HasMany
    {
        return $this->hasMany(LocalMatchStreamReport::class, 'local_match_id');
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(TeamChallenge::class, 'source_id');
    }

    public function isChallenge(): bool
    {
        return $this->source_type === self::SOURCE_CHALLENGE;
    }

    public function isTournament(): bool
    {
        return $this->source_type === self::SOURCE_TOURNAMENT || $this->tournament_id !== null;
    }

    public function canonicalSlug(): string
    {
        if ($this->slug) {
            return $this->slug;
        }

        $a = $this->teamA?->name ?? 'team-a';
        $b = $this->teamB?->name ?? 'team-b';

        return Str::slug($a . ' vs ' . $b) ?: 'local-match';
    }

    public function canonicalStateSlug(): string
    {
        return Str::slug($this->state ?: 'india') ?: 'india';
    }

    public function canonicalCitySlug(): string
    {
        return Str::slug($this->city ?: ($this->ground_city ?: 'local')) ?: 'local';
    }

    public function canonicalUrl(): string
    {
        if (!$this->public_id) {
            return route('local-cricket.matches.show', ['id' => $this->id]);
        }

        return route('local-match.public', [
            'slugAndId' => $this->canonicalSlug() . '-' . $this->public_id,
            'state' => $this->canonicalStateSlug(),
            'city' => $this->canonicalCitySlug(),
        ]);
    }

    /**
     * Organizer can edit scorecard for 2 hours after match ends.
     */
    public function canOrganizerEditScorecard(): bool
    {
        if ($this->ended_at === null) {
            return true;
        }

        return $this->ended_at->copy()->addHours(2)->isFuture();
    }

    /**
     * Return stored result_text or derive a readable result from winner/margin/innings.
     */
    public function displayResultText(): ?string
    {
        if (filled($this->result_text)) {
            return trim((string) $this->result_text);
        }

        if ($this->status === self::STATUS_CANCELLED) {
            return $this->cancellation_reason ?: 'Match Cancelled';
        }

        if ($this->winner_team_id) {
            $winnerName = $this->winnerTeam?->name;
            if (!$winnerName) {
                $winnerName = (int) $this->winner_team_id === (int) $this->team_a_id
                    ? $this->teamA?->name
                    : ((int) $this->winner_team_id === (int) $this->team_b_id ? $this->teamB?->name : null);
            }
            if ($winnerName && $this->margin_value !== null && $this->margin_type) {
                $unit = $this->margin_type === 'wickets'
                    ? ((int) $this->margin_value === 1 ? 'wicket' : 'wickets')
                    : ((int) $this->margin_value === 1 ? 'run' : 'runs');
                return "{$winnerName} won the match by {$this->margin_value} {$unit}";
            }
            if ($winnerName) {
                return "{$winnerName} won the match";
            }
        }

        // Fallback from innings if completed/pending_confirmation without stored result_text
        if (in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_PENDING_CONFIRMATION], true) && $this->relationLoaded('innings') && $this->innings->count() >= 2) {
            $inn1 = $this->innings->firstWhere('innings_number', 1);
            $inn2 = $this->innings->firstWhere('innings_number', 2);
            if ($inn1 && $inn2) {
                $team1Name = (int) $inn1->batting_team_id === (int) $this->team_a_id ? ($this->teamA?->name ?? 'Team A') : ($this->teamB?->name ?? 'Team B');
                $team2Name = (int) $inn2->batting_team_id === (int) $this->team_a_id ? ($this->teamA?->name ?? 'Team A') : ($this->teamB?->name ?? 'Team B');

                if ((int) $inn2->total_runs > (int) $inn1->total_runs) {
                    $wktsRemaining = max(1, (($this->players_per_side ?: 11) - 1) - (int) $inn2->wickets);
                    $unit = $wktsRemaining === 1 ? 'wicket' : 'wickets';
                    return "{$team2Name} won the match by {$wktsRemaining} {$unit}";
                }
                if ((int) $inn1->total_runs > (int) $inn2->total_runs) {
                    $runsMargin = (int) $inn1->total_runs - (int) $inn2->total_runs;
                    $unit = $runsMargin === 1 ? 'run' : 'runs';
                    return "{$team1Name} won the match by {$runsMargin} {$unit}";
                }
                return 'Match Tied';
            }
        }

        return null;
    }

    public function scopeLiveLocal($query)
    {
        return $query->with(['teamA', 'teamB', 'tournament', 'innings'])
            ->whereIn('status', [self::STATUS_LIVE, self::STATUS_INNINGS_BREAK])
            ->orderByDesc('starts_at')
            ->orderByDesc('updated_at');
    }

    public function scopeUpcomingLocal($query)
    {
        return $query->with(['teamA', 'teamB', 'tournament', 'innings'])
            ->whereIn('status', [self::STATUS_SCHEDULED, 'upcoming'])
            ->where(function ($w) {
                $w->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', now()->subHours(2));
            })
            ->orderBy('starts_at');
    }

    public function scopeRecentLocal($query)
    {
        return $query->with([
            'teamA',
            'teamB',
            'tournament',
            'innings',
            'manOfTheMatchMember.user',
            'manOfTheMatchPlayer',
            'manOfMatch',
        ])
            ->where('status', self::STATUS_COMPLETED)
            ->orderByDesc('ended_at')
            ->orderByDesc('updated_at');
    }
}
