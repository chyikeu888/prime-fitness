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
        'pt_expiry_days',
        'package_amount',
        'registration_fee',
        'additional_card_fee',
        'pt_amount',
        'pt_penalty_amount',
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
        'additional_card_fee' => 'integer',
        'pt_sessions' => 'integer',
        'pt_bonus_sessions' => 'integer',
        'pt_expiry_days' => 'integer',
        'pt_amount' => 'integer',
        'pt_penalty_amount' => 'integer',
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
        return $this->package_amount ?? max(0, (int) $this->amount - (int) $this->registration_fee - (int) $this->additional_card_fee - (int) $this->pt_amount - (int) $this->pt_penalty_amount);
    }

    public function getDisplayDateAttribute(): ?\Illuminate\Support\Carbon
    {
        return $this->paid_at ?? $this->created_at;
    }

    public function getDisplayDayNameAttribute(): ?string
    {
        $date = $this->display_date;
        if (!$date) {
            return null;
        }

        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][$date->dayOfWeekIso] ?? null;
    }

    public function getDisplayFullDateAttribute(): ?string
    {
        $date = $this->display_date;
        if (!$date) {
            return null;
        }

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->day . ' ' . ($months[$date->month] ?? $date->format('F')) . ' ' . $date->year;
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
