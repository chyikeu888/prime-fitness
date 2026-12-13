<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PtSessionLog extends Model
{
    protected $fillable = [
        'member_id',
        'personal_trainer_id',
        'session_number',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'session_number' => 'integer',
        'completed_at'   => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function personalTrainer(): BelongsTo
    {
        return $this->belongsTo(PersonalTrainer::class, 'personal_trainer_id');
    }
}
