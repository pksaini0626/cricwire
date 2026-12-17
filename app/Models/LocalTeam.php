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
        'created_by',
        'created_by_user_id',
        'name',
        'slug',
        'team_token',
        'city',
        'state',
        'logo_path',
        'banner_path',
        'state_id',
        'city_id',
        'captain_user_id',
        'vice_captain_user_id',
        'coach_name',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id')
            ->withDefault(fn () => User::find($this->created_by));
    }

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
