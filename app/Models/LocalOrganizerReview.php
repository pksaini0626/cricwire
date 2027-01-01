<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalOrganizerReview extends Model
{
    protected $fillable = [
        'organizer_profile_id',
        'user_id',
        'rating',
        'review',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function organizerProfile(): BelongsTo
    {
        return $this->belongsTo(LocalOrganizerProfile::class, 'organizer_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
