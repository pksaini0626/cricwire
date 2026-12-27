<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_team_id',
        'user_id',
        'player_name',
        'is_verified',
        'role_in_team',
        'is_admin',
        'playing_role',
        'age',
        'email',
        'contact_number',
        'invite_token',
        'invite_token_expires_at',
        'invite_token_used_at',
        'claimed_via',
        'claimed_at',
        'status',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_admin' => 'boolean',
        'invite_token_expires_at' => 'datetime',
        'invite_token_used_at' => 'datetime',
        'claimed_at' => 'datetime',
    ];

    public function isInviteExpired(): bool
    {
        return $this->invite_token_expires_at !== null && $this->invite_token_expires_at->isPast();
    }

    public function isInviteUsed(): bool
    {
        return $this->invite_token_used_at !== null;
    }

    public function isClaimed(): bool
    {
        return $this->user_id !== null;
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'local_team_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
