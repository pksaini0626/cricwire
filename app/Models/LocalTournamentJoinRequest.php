<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentJoinRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_tournament_id',
        'local_team_id',
        'user_id',
        'captain_contact_number',
        'selected_player_ids',
        'status',
        'source',
        'is_waitlist',
        'attempt_number',
        'rejection_reason',
        'reviewed_at',
        'withdrawn_at',
    ];

    protected function casts(): array
    {
        return [
            'selected_player_ids' => 'array',
            'is_waitlist' => 'boolean',
            'attempt_number' => 'integer',
            'reviewed_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'local_team_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }
}
