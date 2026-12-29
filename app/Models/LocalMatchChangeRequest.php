<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchChangeRequest extends Model
{
    public const TYPE_RESCHEDULE = 'reschedule';
    public const TYPE_CANCEL = 'cancel';
    public const TYPE_ABANDON = 'abandon';
    public const TYPE_NO_RESULT = 'no_result';
    public const TYPE_WALKOVER = 'walkover';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'local_match_id',
        'type',
        'proposed_date',
        'proposed_time',
        'proposed_present_team_id',
        'reason',
        'requested_by',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_date' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function localMatch(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
