<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalUserRole extends Model
{
    public const ROLE_CREATOR = 'creator';
    public const ROLE_ORGANIZER = 'organizer';
    public const ROLE_SCORER = 'scorer';

    public const ALLOWED_ROLES = [
        self::ROLE_CREATOR,
        self::ROLE_ORGANIZER,
        self::ROLE_SCORER,
    ];

    protected $fillable = [
        'user_id',
        'role',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
