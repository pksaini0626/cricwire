<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalTournamentStaff extends Model
{
    protected $table = 'local_tournament_staff';

    protected $fillable = [
        'local_tournament_id',
        'user_id',
        'role',
        'assigned_by_user_id',
    ];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }
}
