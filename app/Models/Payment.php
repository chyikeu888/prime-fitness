<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'reference',
        'member_id',
        'plan_id',
        'personal_trainer_id',
        'pt_sessions',
        'pt_bonus_sessions',
        'package_amount',
        'registration_fee',
        'pt_amount',
        'amount',
        'status',
        'method',
        'paid_at',
        'period_start',
        'period_end',
        'proof_path',
        'proof_uploaded_at',
        'member_confirmed_at',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'proof_uploaded_at' => 'datetime',
        'member_confirmed_at' => 'datetime',
        'package_amount' => 'integer',
        'registration_fee' => 'integer',
        'pt_sessions' => 'integer',
        'pt_bonus_sessions' => 'integer',
        'pt_amount' => 'integer',
        'amount' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'plan_id');
    }

    public function personalTrainer(): BelongsTo
    {
        return $this->belongsTo(PersonalTrainer::class, 'personal_trainer_id');
    }

    public function getAmountFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
    }

    public function getEffectivePackageAmountAttribute(): int
    {
        return $this->package_amount ?? max(0, (int) $this->amount - (int) $this->registration_fee - (int) $this->pt_amount);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Lunas',
            'pending' => 'Menunggu',
            'cancelled' => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->method) {
            'cash' => 'Tunai',
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
            default => $this->method,
        };
    }

    public function hasProof(): bool
    {
        return !empty($this->proof_path);
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'PAY-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
