<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    protected $fillable = [
        'member_id',
        'checked_in_at',
        'access_status',
        'notes',
    ];

    protected $casts = [
        'checked_in_at' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function getAccessStatusLabelAttribute(): string
    {
        return $this->access_status === 'allowed' ? 'Diizinkan' : 'Ditolak — masa aktif habis';
    }
}
