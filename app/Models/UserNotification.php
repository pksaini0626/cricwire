<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserNotification extends Model
{
    use HasFactory;

    public const TYPE_BATTLE_CHALLENGE = 'battle_challenge';
    public const TYPE_BATTLE_ACCEPTED = 'battle_accepted';
    public const TYPE_BATTLE_PLAYING_XI = 'battle_playing_xi';
    public const TYPE_BATTLE_RESULT = 'battle_result';
    public const TYPE_TOSS_PREDICTION_RESULT = 'toss_prediction_result';
    public const TYPE_PLAYER_PROFILE_CLAIMED = 'player_profile_claimed';
    public const TYPE_TEAM_JOIN_REQUEST = 'team_join_request';
    public const TYPE_TOURNAMENT_INVITE = 'tournament_invite';
    public const TYPE_TOURNAMENT_INVITE_ACCEPTED = 'tournament_invite_accepted';
    public const TYPE_TOURNAMENT_INVITE_REJECTED = 'tournament_invite_rejected';
    public const TYPE_TOURNAMENT_PUBLISHED = 'tournament_published';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'action_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
