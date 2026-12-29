<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchStatusHistory extends Model
{
    protected $fillable = [
        'local_match_id',
        'old_status',
        'new_status',
        'action',
        'reason',
        'note',
        'old_scheduled_at',
        'new_scheduled_at',
        'metadata',
        'changed_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'old_scheduled_at' => 'datetime',
            'new_scheduled_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }

    public function publicSentence(): string
    {
        $reasonMap = [
            'rain' => 'rain',
            'wet_outfield' => 'wet outfield',
            'team_late' => 'team late',
            'ground_issue' => 'ground issue',
            'light_issue' => 'bad light',
            'scorer_late' => 'scorer late',
            'other' => 'other reason',
        ];
        $reason = $this->reason
            ? ($reasonMap[$this->reason] ?? $this->reason)
            : null;
        $meta = $this->metadata ?? [];

        $sentence = match ($this->action) {
            'delay_update' => 'Delay update'.($reason ? ' due to '.$reason : ''),
            'toss_completed' => 'Toss done',
            'start_late' => 'Match started late',
            'interrupt' => 'Play interrupted'.($reason ? ' due to '.$reason : ''),
            'resume' => 'Play resumed',
            'reduce_overs' => 'Overs reduced'.(isset($meta['new_overs']) ? ' to '.$meta['new_overs'] : ''),
            'revised_target' => 'Target revised'.(isset($meta['new_target_runs']) ? ' to '.$meta['new_target_runs'].' runs' : ''),
            'reschedule' => 'Match rescheduled'.($this->new_scheduled_at ? ' to '.$this->new_scheduled_at->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') : ''),
            'abandon' => 'Match abandoned'.($reason ? ' - '.$reason : ''),
            'no_result' => 'No result'.($reason ? ' - '.$reason : ''),
            'walkover' => 'Walkover recorded'.($reason ? ' - '.$reason : ''),
            'cancel' => 'Match cancelled'.($reason ? ' - '.$reason : ''),
            'expire' => 'Match expired',
            default => 'Match updated',
        };

        if ($this->note && in_array($this->action, ['delay_update', 'interrupt'], true)) {
            $sentence .= ' - '.$this->note;
        }

        return $sentence;
    }
}
