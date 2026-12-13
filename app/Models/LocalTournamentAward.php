<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentAward extends Model
{
    protected $fillable = [
        'local_tournament_id',
        'man_of_series_user_id',
    ];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }

    public function manOfSeries(): BelongsTo
    {
        return $this->belongsTo(User::class, 'man_of_series_user_id');
    }
}
