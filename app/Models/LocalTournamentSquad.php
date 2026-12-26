<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentSquad extends Model
{
    protected $fillable = [
        'local_tournament_id',
        'local_team_id',
        'local_team_member_id',
        'user_id',
        'is_locked',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'locked_at' => 'datetime',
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

    public function member(): BelongsTo
    {
        return $this->belongsTo(LocalTeamMember::class, 'local_team_member_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
