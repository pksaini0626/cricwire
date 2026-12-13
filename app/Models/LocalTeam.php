<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LocalTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'city',
        'state',
        'captain_user_id',
        'vice_captain_user_id',
    ];

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_user_id');
    }

    public function viceCaptain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vice_captain_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(LocalTeamMember::class, 'local_team_id');
    }
}
