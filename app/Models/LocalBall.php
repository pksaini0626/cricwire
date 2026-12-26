<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalBall extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_match_id',
        'innings_id',
        'scored_by_user_id',
        'ball_number',
        'idempotency_key',
        'over_number',
        'ball_in_over',
        'striker_member_id',
        'non_striker_member_id',
        'bowler_member_id',
        'striker_name',
        'non_striker_name',
        'bowler_name',
        'runs',
        'extras',
        'extra_type',
        'is_wicket',
        'wicket_type',
        'dismissed_member_id',
        'fielder_member_id',
        'run_out_runs',
        'commentary',
        'scorer_note',
        'note_added_by_user_id',
        'note_added_by_role',
        'note_updated_at',
    ];

    protected $casts = [
        'is_wicket' => 'boolean',
        'note_updated_at' => 'datetime',
    ];

    public function inning(): BelongsTo
    {
        return $this->belongsTo(LocalInning::class, 'innings_id');
    }

    public function scorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scored_by_user_id');
    }

    public function noteAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'note_added_by_user_id');
    }
}
