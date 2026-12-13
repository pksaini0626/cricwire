<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalCricketReport extends Model
{
    public const REASONS = [
        'asking_for_fees' => 'Asking for Entry / Platform Fees',
        'fake_tournament' => 'Fake Tournament',
        'fraud_organiser' => 'Fraud Organiser',
        'wrong_info' => 'Wrong Info',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'reviewed' => 'Reviewed',
        'action_taken' => 'Action Taken',
        'dismissed' => 'Dismissed',
    ];

    protected $fillable = [
        'reporter_user_id',
        'reported_user_id',
        'local_tournament_id',
        'reason',
        'details',
        'contact_info',
        'status',
        'admin_note',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    public function reportedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(LocalTournament::class, 'local_tournament_id');
    }
}
