<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        'banner_path',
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

    public function followers(): HasMany
    {
        return $this->hasMany(LocalOrganizerFollower::class, 'organizer_profile_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(LocalOrganizerReview::class, 'organizer_profile_id');
    }

    public function isFollowedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->followers()->where('user_id', $user->id)->exists();
    }

    public function avatarUrl(): ?string
    {
        $path = trim((string) ($this->avatar ?? ''));
        if ($path === '') {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : Storage::disk('public')->url($path);
    }

    public function bannerUrl(): ?string
    {
        $path = trim((string) ($this->banner_path ?? ''));
        if ($path === '') {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : Storage::disk('public')->url($path);
    }

    public function districtSlug(): string
    {
        $district = $this->city?->name ?: ($this->user?->city ?: 'india');

        return Str::slug($district) ?: 'india';
    }

    public function nameSlug(): string
    {
        $name = $this->display_name ?: ($this->username ?: 'organizer');

        return Str::slug($name) ?: 'organizer';
    }

    public function publicUrl(): string
    {
        return route('local-cricket.organizer.show.seo', [
            'district' => $this->districtSlug(),
            'organizerName' => $this->nameSlug(),
            'id' => $this->id,
        ]);
    }
}
