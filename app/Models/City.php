<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class City extends Model
{
    protected $fillable = [
        'state_id',
        'name',
    ];

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public static function cachedForState(int $stateId): Collection
    {
        if ($stateId <= 0) {
            return collect();
        }

        return Cache::rememberForever("cities_state_{$stateId}", function () use ($stateId) {
            return static::query()
                ->where('state_id', $stateId)
                ->orderBy('name')
                ->get(['id', 'state_id', 'name']);
        });
    }
}
