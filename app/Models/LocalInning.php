<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalInning extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_match_id',
        'innings_number',
        'batting_team_id',
        'bowling_team_id',
        'total_runs',
        'wickets',
        'legal_balls',
        'target_runs',
        'status',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function balls(): HasMany
    {
        return $this->hasMany(LocalBall::class, 'innings_id');
    }

    public function getOversDisplayAttribute(): string
    {
        $overs = intdiv($this->legal_balls, 6);
        $balls = $this->legal_balls % 6;

        return $overs . '.' . $balls;
    }
}
