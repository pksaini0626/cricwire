<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchUpdate extends Model
{
    use HasFactory;

    protected $fillable = [
        'local_match_id',
        'type',
        'message',
        'created_by_user_id',
        'created_by_role',
        'after_ball_id',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function afterBall(): BelongsTo
    {
        return $this->belongsTo(LocalBall::class, 'after_ball_id');
    }

    public function getTypeLabelAttribute(): string
    {
        return config("local_cricket.match_update_types.{$this->type}", ucfirst(str_replace('_', ' ', (string) $this->type)));
    }
}
