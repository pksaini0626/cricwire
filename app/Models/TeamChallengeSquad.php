<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamChallengeSquad extends Model
{
    use HasFactory;

    public const TYPE_TENTATIVE = 'tentative';
    public const TYPE_FINAL = 'final';

    protected $fillable = [
        'team_challenge_id',
        'local_team_id',
        'local_team_member_id',
        'selection_type',
        'is_extra',
        'selected_by_user_id',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'is_extra' => 'boolean',
            'locked_at' => 'datetime',
        ];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(TeamChallenge::class, 'team_challenge_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'local_team_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(LocalTeamMember::class, 'local_team_member_id');
    }

    public function selectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selected_by_user_id');
    }
}
