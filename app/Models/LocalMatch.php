<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalMatch extends Model
{
    protected $fillable = [
        'organizer_id',
        'match_type',
        'overs',
        'status',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'overs' => 'integer',
            'ended_at' => 'datetime',
        ];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function scorers(): HasMany
    {
        return $this->hasMany(LocalMatchScorer::class, 'local_match_id');
    }

    /**
     * Organizer can edit scorecard for 2 hours after match ends.
     */
    public function canOrganizerEditScorecard(): bool
    {
        if ($this->ended_at === null) {
            return true;
        }

        return $this->ended_at->copy()->addHours(2)->isFuture();
    }
}
