<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class State extends Model
{
    protected $fillable = [
        'name',
        'code',
        'country',
    ];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class)->orderBy('name');
    }

    public static function cachedAll(): Collection
    {
        return Cache::rememberForever('states_india', function () {
            return static::query()
                ->orderBy('name')
                ->get(['id', 'name', 'code']);
        });
    }
}
