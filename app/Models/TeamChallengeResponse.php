<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamChallengeResponse extends Model
{
    use HasFactory;

    public const TYPE_COUNTER = 'counter';
    public const TYPE_INTEREST = 'interest';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_SELECTED = 'selected';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_FILLED = 'filled';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'team_challenge_id',
        'responding_team_id',
        'responded_by_user_id',
        'response_type',
        'proposed_terms',
        'message',
        'contact_name',
        'contact_number',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'proposed_terms' => 'array',
        ];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(TeamChallenge::class, 'team_challenge_id');
    }

    public function respondingTeam(): BelongsTo
    {
        return $this->belongsTo(LocalTeam::class, 'responding_team_id');
    }

    public function respondedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by_user_id');
    }
}
