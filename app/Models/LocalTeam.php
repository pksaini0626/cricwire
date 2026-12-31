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
        'admin_user_id',
        'name',
        'short_name',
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
        'matches_played',
        'matches_won',
        'matches_lost',
        'is_blocked',
        'blocked_reason',
        'blocked_at',
        'blocked_by',
    ];

    protected $casts = [
        'matches_played' => 'integer',
        'matches_won' => 'integer',
        'matches_lost' => 'integer',
        'is_blocked' => 'boolean',
        'blocked_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id')
            ->withDefault(fn () => User::find($this->created_by));
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id')
            ->withDefault(fn () => User::find($this->created_by_user_id ?? $this->created_by));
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

    public function isAdmin(?User $user): bool
    {
        return $this->isAdminUserId($user?->id);
    }

    public function isAdminUserId(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        $adminId = $this->admin_user_id ?? $this->created_by_user_id ?? $this->created_by;

        return $adminId !== null && (int) $adminId === (int) $userId;
    }

    public function isCaptainUserId(?int $userId): bool
    {
        return $userId !== null && $this->captain_user_id !== null && (int) $this->captain_user_id === (int) $userId;
    }

    public function isBlocked(): bool
    {
        return (bool) $this->is_blocked;
    }

    public function stateRecord(): BelongsTo
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function cityRecord(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }
}
