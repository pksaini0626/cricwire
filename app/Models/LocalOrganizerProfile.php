<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalOrganizerProfile extends Model
{
    public const RESERVED_USERNAMES = [
        'create', 'edit', 'admin', 'cricwire', 'tournament', 'tournaments',
        'match', 'matches', 'team', 'teams', 'player', 'players', 'scorer',
        'organizer', 'organiser',
    ];

    protected $fillable = [
        'user_id',
        'username',
        'display_name',
        'avatar',
        'state_id',
        'city_id',
        'show_district',
        'about',
        'contact_number',
        'whatsapp_number',
        'show_contact',
        'show_whatsapp',
        'instagram_url',
        'youtube_url',
        'facebook_url',
        'is_active',
    ];

    protected $casts = [
        'show_district' => 'boolean',
        'show_contact' => 'boolean',
        'show_whatsapp' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(State::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function publicUrl(): string
    {
        return route('local-cricket.organizer.show', $this->username);
    }
}
