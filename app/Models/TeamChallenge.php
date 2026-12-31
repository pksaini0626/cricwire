<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeamChallenge extends Model
{
    use HasFactory;

    public const MODE_DIRECT = 'direct';
    public const MODE_OPEN = 'open';

    public const STATUS_PENDING_CAPTAIN_APPROVAL = 'pending_captain_approval';
    public const STATUS_PENDING = 'pending';
    public const STATUS_COUNTERED = 'countered';
    public const STATUS_OPEN = 'open';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_REJECTED_BY_CAPTAIN = 'rejected_by_captain';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_CAPTAIN_APPROVAL,
        self::STATUS_PENDING,
        self::STATUS_COUNTERED,
        self::STATUS_OPEN,
    ];

    public const GROUND_WE_HAVE = 'we_have_ground';
    public const GROUND_WE_NEED = 'we_need_ground';
    public const GROUND_OPPONENT = 'opponent_ground';

    public const GROUND_CHOICES = [
        self::GROUND_WE_HAVE => 'We have a ground',
        self::GROUND_WE_NEED => 'We need a ground',
        self::GROUND_OPPONENT => "We will play at opponent's ground",
    ];

    public const RULE_PRESETS = [
        'lbw' => 'LBW',
        'run_on_wide' => 'Run on Wide',
        'free_hit' => 'Free Hit on No Ball',
        'mankad' => 'Mankad Allowed',
        'super_over' => 'Super Over on Tie',
    ];

    public const MAX_ACTIVE_DIRECT_PER_TEAM = 5;
    public const MAX_ACTIVE_OPEN_PER_TEAM = 3;

    protected $fillable = [
        'challenger_team_id',
        'opponent_team_id',
        'created_by_user_id',
        'mode',
        'status',
        'target_state',
        'target_district',
        'match_date',
        'start_time',
        'match_type',
        'overs',
        'players_per_side',
        'ball_type',
        'pitch_type',
        'ground_choice',
        'ground_name',
        'ground_address',
        'rules',
        'rules_note',
        'match_fee',
        'prize',
        'challenger_contact_name',
        'challenger_contact_number',
        'opponent_contact_name',
        'opponent_contact_number',
        'contact_revealed_at',
        'approved_by_user_id',
        'approved_at',
        'accepted_by_user_id',
        'accepted_at',
        'cancelled_by_user_id',
        'cancellation_reason',
        'cancelled_at',
        'is_late_cancellation',
        'expires_at',
        'reminder_sent_at',
        'challenger_squad_locked_at',
        'opponent_squad_locked_at',
    ];

    protected function casts(): array
    {
        return [
            'match_date' => 'date',
            'overs' => 'integer',
            'players_per_side' => 'integer',
            'rules' => 'array',
            'contact_revealed_at' => 'datetime',
            'approved_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_late_cancellation' => 'boolean',
            'expires_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'challenger_squad_locked_at' => 'datetime',
            'opponent_squad_locked_at' => 'datetime',
        ];
    }

    public function challengerTeam(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'challenger_team_id');
    }

    public function opponentTeam(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'opponent_team_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function acceptedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accepted_by_user_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(TeamChallengeResponse::class, 'team_challenge_id')->orderByDesc('created_at');
    }

    public function squads(): HasMany
    {
        return $this->hasMany(TeamChallengeSquad::class, 'team_challenge_id');
    }

    public function matchDateTime(): Carbon
    {
        $date = $this->match_date instanceof Carbon ? $this->match_date->format('Y-m-d') : (string) $this->match_date;
        return Carbon::parse("{$date} {$this->start_time}", config('app.timezone'));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_CAPTAIN_APPROVAL => 'Pending Captain Approval',
            self::STATUS_PENDING => 'Waiting for Opponent',
            self::STATUS_COUNTERED => 'Counter Proposal Sent',
            self::STATUS_OPEN => 'Open Challenge (Live)',
            self::STATUS_ACCEPTED => 'Accepted (Upcoming)',
            self::STATUS_DECLINED => 'Declined',
            self::STATUS_REJECTED_BY_CAPTAIN => 'Rejected by Captain',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_EXPIRED => 'Expired',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public static function eligibleTeamsForUser(?User $user): \Illuminate\Support\Collection
    {
        if (! $user) {
            return collect();
        }

        $userId = (int) $user->id;

        $teams = LocalTeam::query()
            ->withCount('members')
            ->where(function ($q) use ($userId) {
                $q->where('created_by_user_id', $userId)
                    ->orWhere('created_by', $userId)
                    ->orWhere('admin_user_id', $userId)
                    ->orWhere('captain_user_id', $userId);
            })
            ->orderByDesc('created_at')
            ->get();

        $created = collect();
        $captainOnly = collect();

        foreach ($teams as $team) {
            $isCreator = (int) ($team->created_by_user_id ?? 0) === $userId
                || (int) ($team->created_by ?? 0) === $userId
                || (int) ($team->admin_user_id ?? 0) === $userId;

            if ($isCreator) {
                $created->push($team);
            } elseif ((int) ($team->captain_user_id ?? 0) === $userId) {
                $captainOnly->push($team);
            }
        }

        return $created->merge($captainOnly)->unique('id')->values();
    }

    public function openMatchCode(): string
    {
        return 'OM-' . $this->id;
    }

    public function shareUrl(): string
    {
        return route('local-cricket.challenges.show', $this->id);
    }

    public function whatsappShareUrl(): string
    {
        $url = $this->shareUrl();
        $teamName = $this->challengerTeam?->name ?? 'Our Team';
        $dateStr = $this->match_date?->format('d M Y') ?? '';
        $timeStr = $this->start_time ? Carbon::parse($this->start_time)->format('h:i A') : '';
        $text = "🏏 Open Match Challenge!\n"
            . "{$teamName} is looking for an opponent.\n"
            . "📅 {$dateStr} at {$timeStr}\n"
            . "📍 {$this->ground_name}, {$this->target_district}\n"
            . "🎯 {$this->overs} Overs • {$this->players_per_side}v{$this->players_per_side} • " . ucfirst($this->ball_type) . " Ball\n\n"
            . "Challenge now: {$url}";

        return 'https://wa.me/?text=' . rawurlencode($text);
    }

    public function isExpired(): bool
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        return $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now(config('app.timezone')));
    }

    public static function isLeadership(?LocalTeam $team, ?User $user): bool
    {
        if (!$team || !$user) {
            return false;
        }

        return (int) $team->admin_user_id === (int) $user->id
            || (int) $team->created_by_user_id === (int) $user->id
            || (int) $team->created_by === (int) $user->id
            || (int) $team->captain_user_id === (int) $user->id
            || (int) $team->vice_captain_user_id === (int) $user->id;
    }

    public static function isCaptainOrCreator(?LocalTeam $team, ?User $user): bool
    {
        if (!$team || !$user) {
            return false;
        }

        return (int) $team->admin_user_id === (int) $user->id
            || (int) $team->created_by_user_id === (int) $user->id
            || (int) $team->created_by === (int) $user->id
            || (int) $team->captain_user_id === (int) $user->id;
    }

    public static function isMember(?LocalTeam $team, ?User $user): bool
    {
        if (!$team || !$user) {
            return false;
        }

        if (self::isLeadership($team, $user)) {
            return true;
        }

        return $team->members()->where('user_id', $user->id)->exists();
    }

    public function canViewContacts(?User $user): bool
    {
        if (!$user || !$this->contact_revealed_at) {
            return false;
        }

        if (self::isLeadership($this->challengerTeam, $user)) {
            return true;
        }

        if ($this->opponentTeam && self::isLeadership($this->opponentTeam, $user)) {
            return true;
        }

        // For open challenges, interested team leadership can see challenger contact after submitting interest
        if ($this->mode === self::MODE_OPEN) {
            $interestedTeamIds = $this->responses()
                ->where('response_type', TeamChallengeResponse::TYPE_INTEREST)
                ->whereIn('status', [TeamChallengeResponse::STATUS_PENDING, TeamChallengeResponse::STATUS_SELECTED])
                ->pluck('responding_team_id');

            foreach ($interestedTeamIds as $teamId) {
                $team = LocalTeam::find($teamId);
                if (self::isLeadership($team, $user)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function canViewResponseContact(TeamChallengeResponse $response, ?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isLeadership($response->respondingTeam, $user)) {
            return true;
        }

        if (self::isLeadership($this->challengerTeam, $user)) {
            return in_array($response->status, [
                TeamChallengeResponse::STATUS_PENDING,
                TeamChallengeResponse::STATUS_SELECTED,
            ], true);
        }

        return false;
    }

    public function isMatchStarted(): bool
    {
        $linkedMatch = LocalMatch::where('source_type', LocalMatch::SOURCE_CHALLENGE)
            ->where('source_id', $this->id)
            ->first();

        if (! $linkedMatch) {
            return false;
        }

        if ($linkedMatch->actual_start_at !== null) {
            return true;
        }

        return ! in_array($linkedMatch->status, [LocalMatch::STATUS_VENUE_PENDING, LocalMatch::STATUS_SCHEDULED], true);
    }

    public function isInstantChallenge(): bool
    {
        $anchor = $this->accepted_at ?: $this->created_at;
        if (! $anchor) {
            return false;
        }

        $matchStart = $this->matchDateTime();

        // Instant matches start right away or within 24h of creation/acceptance
        return $anchor->diffInHours($matchStart, false) <= 24;
    }

    public function canEditFinalSquad(): bool
    {
        if ($this->status !== self::STATUS_ACCEPTED) {
            return false;
        }

        // Only block if scorer has actually started the match
        if ($this->isMatchStarted()) {
            return false;
        }

        // Instant match: NO time cutoff before scorer starts the match
        if ($this->isInstantChallenge()) {
            return true;
        }

        // Scheduled matches / tournaments: lock 30 minutes before match start
        $matchStart = $this->matchDateTime();
        $now = now(config('app.timezone'));

        return $now->lessThan($matchStart->copy()->subMinutes(30));
    }
}
