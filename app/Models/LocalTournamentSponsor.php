<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentSponsor extends Model
{
    protected $fillable = [
        'local_tournament_id',
        'name',
        'tier',
        'logo_path',
        'banner_path',
        'website_url',
        'tagline',
        'display_order',
        'is_active',
        'show_on_matches',
        'show_on_ticker',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
            'show_on_matches' => 'boolean',
            'show_on_ticker' => 'boolean',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }
}
