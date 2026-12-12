<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberActivationOtp extends Model
{
    protected $fillable = [
        'member_id',
        'email',
        'otp_hash',
        'expires_at',
        'attempts',
        'resend_count',
        'last_sent_at',
        'verified_at',
    ];

    protected $casts = [
        'expires_at'   => 'datetime',
        'last_sent_at' => 'datetime',
        'verified_at'  => 'datetime',
        'attempts'     => 'integer',
        'resend_count' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
