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
    public const STATUS_INTERRUPTED = 'interrupted';
    public const STATUS_ABANDONED = 'abandoned';
    public const STATUS_NO_RESULT = 'no_result';
    public const STATUS_WALKOVER = 'walkover';
    public const STATUS_EXPIRED = 'expired';

    public const DELAY_REASONS = ['rain', 'wet_outfield', 'team_late', 'ground_issue', 'light_issue', 'scorer_late', 'other'];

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
        'group_id',
        'stage_type',
        'round_number',
        'match_number',
        'bracket_label',
        'next_match_id',
        'next_match_slot',
        'team_a_id',
        'team_b_id',
        'team_a_source_label',
        'team_b_source_label',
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
        'scorer_pin_expires_at',
        'overlay_token',
        'overlay_token_rotated_at',
        'overlay_version',
        'scheduled_at',
        'reporting_at',
        'actual_start_at',
        'delay_reason',
        'delay_note',
        'expected_next_update_at',
        'last_status_updated_by_user_id',
        'last_status_updated_at',
        'abandon_reason',
        'no_result_reason',
        'abandoned_at',
        'walkover_reason',
        'walkover_present_team_id',
        'reschedule_count',
        'revised_target_runs',
        'closure_pending_at',
        'share_points_snapshot',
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
            'next_match_id' => 'integer',
            'round_number' => 'integer',
            'match_number' => 'integer',
            'margin_value' => 'integer',
            'balls_remaining' => 'integer',
            'captain_a_confirmed_at' => 'datetime',
            'captain_b_confirmed_at' => 'datetime',
            'disputed_at' => 'datetime',
            'stats_applied_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'captain_reminder_sent_at' => 'datetime',
            'closure_pending_at' => 'datetime',
            'share_points_snapshot' => 'boolean',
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
            'reporting_at' => 'datetime',
            'actual_start_at' => 'datetime',
            'expected_next_update_at' => 'datetime',
            'last_status_updated_at' => 'datetime',
            'abandoned_at' => 'datetime',
            'scorer_pin_expires_at' => 'datetime',
            'reschedule_count' => 'integer',
            'revised_target_runs' => 'integer',
        ];
    }

    public function scorerPinExpiresAt(): \Carbon\Carbon
    {
        $matchDate = $this->scheduled_at ?: $this->starts_at;

        return $matchDate ? $matchDate->copy()->addDays(2) : now()->addDays(7);
    }

    public function isScorerPinExpired(): bool
    {
        return $this->scorer_pin_expires_at !== null && $this->scorer_pin_expires_at->isPast();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LocalMatchStatusHistory::class, 'local_match_id')->orderBy('id');
    }

    public function lastStatusUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_status_updated_by_user_id');
    }

    public const EDIT_WINDOW_HOURS = 24;

    public function editWindowExpiresAt(): ?\Carbon\Carbon
    {
        if ($this->status !== self::STATUS_COMPLETED) {
            return null;
        }

        $base = $this->ended_at ?: $this->updated_at;
        return $base ? $base->copy()->addHours(self::EDIT_WINDOW_HOURS) : null;
    }

    public function isEditWindowExpired(): bool
    {
        $expiresAt = $this->editWindowExpiresAt();
        return $expiresAt !== null && $expiresAt->isPast();
    }

    public function canScorerEditDirectly(): bool
    {
        return $this->status !== self::STATUS_COMPLETED;
    }

    public function requiresDualCaptainApproval(): bool
    {
        return $this->status === self::STATUS_COMPLETED && ! $this->isEditWindowExpired();
    }

    public function isDelayedAwaitingUpdate(): bool
    {
        if ($this->status !== self::STATUS_SCHEDULED || $this->actual_start_at !== null) {
            return false;
        }

        if ($this->toss_status === self::TOSS_COMPLETED) {
            return false;
        }

        if ($this->scheduled_at === null) {
            return false;
        }

        return $this->scheduled_at->copy()->addMinutes(15)->isPast();
    }

    public function isTossDoneStartPending(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && $this->actual_start_at === null
            && $this->toss_status === self::TOSS_COMPLETED;
    }

    public function isLiveSectionMatch(): bool
    {
        return in_array($this->status, [self::STATUS_LIVE, self::STATUS_INNINGS_BREAK, self::STATUS_INTERRUPTED], true)
            || $this->isTossDoneStartPending();
    }

    public function isHiddenFromListings(): bool
    {
        if ($this->actual_start_at !== null || $this->isTossDoneStartPending()) {
            return false;
        }

        if (! in_array($this->status, [self::STATUS_SCHEDULED, self::STATUS_VENUE_PENDING, 'upcoming'], true)) {
            return false;
        }

        $candidates = array_filter([$this->scheduled_at, $this->starts_at, $this->last_status_updated_at]);
        if (! $candidates) {
            return false;
        }

        $latest = collect($candidates)->sortByDesc(fn ($dt) => $dt->timestamp)->first();

        return $latest->copy()->addHours(2)->isPast();
    }

    public function delayReasonText(?string $reason = null): ?string
    {
        $reason = $reason ?? $this->delay_reason;

        return match ($reason) {
            'rain' => 'rain',
            'wet_outfield' => 'wet outfield',
            'team_late' => 'team late',
            'ground_issue' => 'ground issue',
            'light_issue' => 'bad light',
            'scorer_late' => 'scorer late',
            'other' => 'other reason',
            default => null,
        };
    }

    public function displayStatusKey(): string
    {
        if (in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_ABANDONED,
            self::STATUS_NO_RESULT,
            self::STATUS_WALKOVER,
            self::STATUS_CANCELLED,
            self::STATUS_EXPIRED,
            self::STATUS_PENDING_CONFIRMATION,
            self::STATUS_DISPUTED,
        ], true)) {
            return $this->status;
        }

        if ($this->status === self::STATUS_LIVE) {
            return 'live';
        }

        if ($this->status === self::STATUS_INTERRUPTED) {
            return 'interrupted';
        }

        if ($this->closure_pending_at !== null && in_array($this->status, [self::STATUS_SCHEDULED, 'upcoming'], true) && $this->actual_start_at === null) {
            return 'closure_pending';
        }

        if ($this->isDelayedAwaitingUpdate()) {
            return 'delayed';
        }

        if ($this->isTossDoneStartPending()) {
            return 'toss_done';
        }

        if (in_array($this->status, [self::STATUS_SCHEDULED, 'upcoming'], true)
            && $this->actual_start_at === null
            && (int) ($this->reschedule_count ?? 0) > 0) {
            return 'rescheduled';
        }

        if (in_array($this->status, [self::STATUS_SCHEDULED, 'upcoming'], true)
            && $this->actual_start_at === null
            && $this->scheduled_at !== null
            && $this->scheduled_at->isPast()) {
            return 'toss_pending';
        }

        if ($this->status === self::STATUS_INNINGS_BREAK) {
            return 'innings_break';
        }

        return 'upcoming';
    }

    public function displayStatusLabel(): string
    {
        $teamName = null;
        if ($this->status === self::STATUS_WALKOVER) {
            $winningId = $this->winner_team_id ?: $this->walkover_present_team_id;
            if ((int) $winningId === (int) $this->team_a_id) {
                $teamName = $this->teamA?->name;
            } elseif ((int) $winningId === (int) $this->team_b_id) {
                $teamName = $this->teamB?->name;
            }
        }

        return match ($this->displayStatusKey()) {
            'completed' => 'Completed',
            'abandoned' => trim('Abandoned'.($this->abandon_reason ? ' - '.$this->abandon_reason : '')),
            'no_result' => 'No result',
            'walkover' => trim('Walkover'.($teamName ? ' - '.$teamName : '')),
            'cancelled' => trim('Cancelled'.($this->cancellation_reason ? ' - '.$this->cancellation_reason : '')),
            'expired' => 'Expired',
            'closure_pending' => 'Closure pending',
            'pending_confirmation' => 'Result pending confirmation',
            'disputed' => 'Disputed',
            'live' => 'Live',
            'interrupted' => $this->delay_reason
                ? 'Play interrupted - '.$this->delayReasonText()
                : 'Play interrupted',
            'delayed' => $this->delay_reason
                ? 'Delayed due to '.$this->delayReasonText()
                : 'Delayed awaiting update',
            'toss_done' => 'Toss done - start pending',
            'rescheduled' => 'Rescheduled to '.($this->scheduled_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'a new time'),
            'toss_pending' => 'Toss pending',
            'innings_break' => 'Live - innings break',
            default => 'Upcoming',
        };
    }

    public function displayStatusBadgeClasses(): string
    {
        $color = match ($this->displayStatusKey()) {
            'live', 'completed', 'innings_break', 'upcoming' => 'border-emerald-500/40 bg-emerald-500/15 text-emerald-700',
            'abandoned', 'no_result', 'walkover', 'pending_confirmation', 'delayed', 'closure_pending' => 'border-amber-500/40 bg-amber-500/15 text-amber-700',
            'interrupted', 'cancelled', 'disputed' => 'border-rose-500/40 bg-rose-500/15 text-rose-700',
            default => 'border-slate-300 bg-slate-100 text-slate-700',
        };

        return 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold '.$color;
    }

    public function lastStatusUpdatedRoleLabel(): ?string
    {
        $userId = $this->last_status_updated_by_user_id;
        if (! $userId) {
            return null;
        }

        $userId = (int) $userId;
        $scorerIds = $this->scorers()->pluck('user_id')->map(fn ($id) => (int) $id)->push((int) $this->scorer_id);
        if ($scorerIds->contains($userId)) {
            return 'Scorer';
        }

        $organizerIds = array_filter([(int) $this->organizer_id, (int) $this->tournament?->organizer_id]);
        if (in_array($userId, $organizerIds, true)) {
            return 'Organiser';
        }

        if ((int) $this->creator_id === $userId) {
            return 'Creator';
        }

        $captainIds = array_filter([
            (int) $this->team_a_captain_id,
            (int) $this->team_b_captain_id,
            (int) $this->teamACaptain?->id,
            (int) $this->teamBCaptain?->id,
        ]);
        if (in_array($userId, $captainIds, true)) {
            return 'Captain';
        }

        return 'Match staff';
    }

    public function delayPublicLine(): ?string
    {
        $hasDelayInfo = $this->delay_reason !== null || $this->delay_note !== null || $this->expected_next_update_at !== null;

        if (! $hasDelayInfo && $this->status !== self::STATUS_INTERRUPTED) {
            return null;
        }

        $parts = [];
        if ($this->delay_reason) {
            $parts[] = 'Reason: '.$this->delayReasonText();
        }
        if ($this->delay_note) {
            $parts[] = $this->delay_note;
        }
        if ($this->expected_next_update_at) {
            $parts[] = 'Next update by '.$this->expected_next_update_at->copy()->timezone('Asia/Kolkata')->format('d M, h:i A').' IST';
        }
        if ($this->last_status_updated_at) {
            $role = $this->lastStatusUpdatedRoleLabel();
            $parts[] = 'Last updated '.$this->last_status_updated_at->copy()->timezone('Asia/Kolkata')->format('d M, h:i A').' IST'
                .($role ? ' by '.$role : '');
        }

        return $parts ? implode(' - ', $parts) : null;
    }

    public function sharePreviewText(): string
    {
        $teamA = $this->teamA?->name ?? 'Team A';
        $teamB = $this->teamB?->name ?? 'Team B';

        return "{$teamA} vs {$teamB} - {$this->displayStatusLabel()}";
    }

    public function sharePreviewDescription(): string
    {
        $extra = $this->overs ? " {$this->overs}-over local cricket match" : ' Local cricket match';
        $place = collect([$this->ground_name, $this->city, $this->state])->filter()->implode(', ');

        return $this->sharePreviewText().'.'.$extra.($place ? " at {$place}" : '').' on Cricwire.';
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

    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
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
            ->where(function ($w) {
                $w->whereIn('status', [self::STATUS_LIVE, self::STATUS_INNINGS_BREAK, self::STATUS_INTERRUPTED])
                    ->orWhere(function ($q) {
                        $q->where('status', self::STATUS_SCHEDULED)
                            ->where('toss_status', self::TOSS_COMPLETED)
                            ->whereNull('actual_start_at');
                    });
            })
            ->orderByDesc('starts_at')
            ->orderByDesc('updated_at');
    }

    public function scopeUpcomingLocal($query)
    {
        return $query->with(['teamA', 'teamB', 'tournament', 'innings'])
            ->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_VENUE_PENDING, 'upcoming'])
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
