<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalMatch extends Model
{
    protected $fillable = [
        'organizer_id',
        'tournament_id',
        'team_a_id',
        'team_b_id',
        'team_a_captain_id',
        'team_a_vice_captain_id',
        'team_b_captain_id',
        'team_b_vice_captain_id',
        'ground_name',
        'ground_city',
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
        'scheduled_at',
        'match_timing',
        'ended_at',
        'man_of_match_user_id',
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
            'scheduled_at' => 'datetime',
            'ended_at' => 'datetime',
            'last_edited_at' => 'datetime',
            'is_edit_unlocked' => 'boolean',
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

    public function scorers(): HasMany
    {
        return $this->hasMany(LocalMatchScorer::class, 'local_match_id');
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
}
