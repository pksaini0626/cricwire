<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocalMatchEdit extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'local_match_id',
        'edited_by_user_id',
        'edit_note',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(LocalMatch::class, 'local_match_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by_user_id');
    }
}
