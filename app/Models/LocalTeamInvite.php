<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTeamInvite extends Model
{
    protected $fillable = [
        'local_tournament_id',
        'team_slot_name',
        'invite_token',
        'invited_creator_id',
        'status',
        'created_by',
        'rejection_reason',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }

    public function invitedCreator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_creator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
