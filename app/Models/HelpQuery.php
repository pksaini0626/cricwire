<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HelpQuery extends Model
{
    public const STATUS_NEW = 'new';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';

    public const CATEGORIES = [
        'tournament' => 'Tournament',
        'team' => 'Team',
        'live_scoring' => 'Live Scoring',
        'player_profile' => 'Player Profile',
        'account' => 'Account',
        'other' => 'Other',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'contact',
        'category',
        'message',
        'status',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
