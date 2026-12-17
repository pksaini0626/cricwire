<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchStreamReport extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'local_match_id',
        'reported_by',
        'reason',
        'status',
    ];

    public function localMatch(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
