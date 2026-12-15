<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Poll extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_id',
        'question',
        'image',
        'option_a',
        'option_b',
        'option_c',
        'votes_a',
        'votes_b',
        'votes_c',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'votes_a' => 'integer',
            'votes_b' => 'integer',
            'votes_c' => 'integer',
        ];
    }

    public function match()
    {
        return $this->belongsTo(CricketMatch::class, 'match_id');
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }

    public function scopeActiveValid($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where('question', 'not like', '%Team A and Team B%')
            ->where('option_a', '!=', 'Team A')
            ->where('option_b', '!=', 'Team B')
            ->where('question', 'not like', '%TBD%')
            ->where('question', 'not like', '%TBA%');
    }

    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->image)) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image);
    }
}

