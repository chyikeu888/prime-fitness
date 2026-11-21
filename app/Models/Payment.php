<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'reference',
        'member_id',
        'amount',
        'status',
        'method',
        'paid_at',
        'period_start',
        'period_end',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'period_start' => 'date',
        'period_end' => 'date',
        'amount' => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function getAmountFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 0, ',', '.');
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

    public static function generateReference(): string
    {
        return 'PAY-' . now()->format('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
}
