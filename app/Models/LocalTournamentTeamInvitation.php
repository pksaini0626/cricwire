<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentTeamInvitation extends Model
{
    protected $fillable = [
        'local_tournament_id',
        'local_team_id',
        'group_id',
        'invited_by_user_id',
        'message',
        'entry_fee_snapshot',
        'status',
        'active_invite_key',
        'responded_by_user_id',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_fee_snapshot' => 'integer',
            'responded_at' => 'datetime',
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

    public function group(): BelongsTo
    {
        return $this->belongsTo(LocalTournamentGroup::class, 'group_id');
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_user_id');
    }
}
