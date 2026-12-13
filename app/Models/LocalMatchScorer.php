<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchScorer extends Model
{
    public const ROLE_PRIMARY = 'primary';
    public const ROLE_BACKUP = 'backup';

    protected $fillable = [
        'local_match_id',
        'user_id',
        'scorer_role',
        'is_active',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Backup can take over if active scorer has last_seen_at older than 2 minutes (or null).
     */
    public function isInactiveForTakeOver(): bool
    {
        if ($this->last_seen_at === null) {
            return true;
        }

        return $this->last_seen_at->lte(now()->subMinutes(2));
    }
}
